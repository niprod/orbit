<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\WebauthnService;
use Cake\Http\Response;
use Cake\I18n\FrozenTime;
use Cake\Log\Log;
use Throwable;

class MyAccountController extends AppController
{
    private const REGISTRATION_SESSION_KEY = 'Orbit.webauthnRegistration';

    public function index(): void
    {
        $credentials = $this->fetchTable('WebauthnCredentials')->find()
            ->where(['user_id' => $this->currentUserId()])
            ->orderBy(['created_at' => 'DESC', 'id' => 'DESC'])
            ->all();
        $this->set(compact('credentials'));
    }

    public function registrationOptions(): Response
    {
        $this->request->allowMethod(['post']);
        if (!$this->allowSessionAttempt('Orbit.webauthnRegistrationRate', 10, 300)) {
            return $this->json(['success' => false, 'message' => __('Trop de tentatives. Réessayez dans quelques minutes.')], 429);
        }
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['success' => false, 'message' => 'Authentication required.'], 401);
        }

        try {
            $webauthn = new WebauthnService();
            $rows = $this->fetchTable('WebauthnCredentials')->find()
                ->where(['user_id' => $user->id])
                ->all();
            $records = [];
            foreach ($rows as $row) {
                $records[] = $webauthn->deserializeRecord((string)$row->credential_data);
            }
            $options = $webauthn->creationOptions($user, $records);
            $this->request->getSession()->write(self::REGISTRATION_SESSION_KEY, [
                'user_id' => (int)$user->id,
                'created_at' => time(),
                'options' => $webauthn->serializeOptions($options),
            ]);

            return $this->json(['success' => true, 'publicKey' => $webauthn->optionsToArray($options)]);
        } catch (Throwable $exception) {
            Log::error('WebAuthn registration options failed: ' . $exception->getMessage());

            return $this->json(['success' => false, 'message' => __('Impossible de préparer la clé d’accès.')], 422);
        }
    }

    public function registerCredential(): Response
    {
        $this->request->allowMethod(['post']);
        $challenge = $this->consumeChallenge(self::REGISTRATION_SESSION_KEY);
        $user = $this->currentUser();
        if ($user === null || $challenge === null || (int)$challenge['user_id'] !== (int)$user->id) {
            return $this->json(['success' => false, 'message' => __('La demande a expiré. Recommencez.')], 422);
        }

        try {
            $credentialPayload = $this->request->getData('credential');
            $credentialJson = json_encode($credentialPayload, JSON_THROW_ON_ERROR);
            $webauthn = new WebauthnService();
            $options = $webauthn->deserializeCreationOptions((string)$challenge['options']);
            $record = $webauthn->verifyRegistration($credentialJson, $options);
            $label = trim((string)$this->request->getData('label', ''));
            if ($label === '') {
                $label = __('Clé d’accès du {0}', FrozenTime::now()->i18nFormat('dd/MM/yyyy'));
            }
            $entity = $this->fetchTable('WebauthnCredentials')->newEntity([
                'user_id' => $user->id,
                'credential_id' => $record->publicKeyCredentialId,
                'credential_data' => $webauthn->serializeRecord($record),
                'label' => mb_substr($label, 0, 120),
            ]);
            if (!$this->fetchTable('WebauthnCredentials')->save($entity)) {
                return $this->json(['success' => false, 'message' => __('Cette clé n’a pas pu être enregistrée.')], 422);
            }
            Log::notice(sprintf('WebAuthn credential registered for user %d (credential %d).', $user->id, $entity->id));

            return $this->json(['success' => true, 'message' => __('La clé d’accès a été ajoutée.')]);
        } catch (Throwable $exception) {
            Log::warning('WebAuthn registration verification failed: ' . $exception->getMessage());

            return $this->json(['success' => false, 'message' => __('La clé d’accès n’a pas pu être vérifiée.')], 422);
        }
    }

    public function deleteCredential(?string $id = null): Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $credential = $this->fetchTable('WebauthnCredentials')->find()
            ->where(['id' => (int)$id, 'user_id' => $this->currentUserId()])
            ->first();
        if ($credential === null) {
            return $this->redirect(['action' => 'index']);
        }
        if ($this->fetchTable('WebauthnCredentials')->delete($credential)) {
            Log::notice(sprintf('WebAuthn credential %d deleted by user %d.', $credential->id, $this->currentUserId()));
            $this->Flash->success(__('La clé d’accès a été supprimée.'));
        } else {
            $this->Flash->error(__('La clé d’accès n’a pas pu être supprimée.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function renameCredential(?string $id = null): Response
    {
        $this->request->allowMethod(['post', 'patch']);
        $credential = $this->fetchTable('WebauthnCredentials')->find()
            ->where(['id' => (int)$id, 'user_id' => $this->currentUserId()])
            ->first();
        if ($credential === null) {
            return $this->redirect(['action' => 'index']);
        }
        $label = trim((string)$this->request->getData('label'));
        if ($label === '' || mb_strlen($label) > 120) {
            $this->Flash->error(__('Le nom de la clé doit contenir entre 1 et 120 caractères.'));
        } else {
            $credential->label = $label;
            if ($this->fetchTable('WebauthnCredentials')->save($credential)) {
                $this->Flash->success(__('Le nom de la clé a été modifié.'));
            } else {
                $this->Flash->error(__('Le nom de la clé n’a pas pu être modifié.'));
            }
        }

        return $this->redirect(['action' => 'index']);
    }

    /** @return array<string, mixed>|null */
    private function consumeChallenge(string $key): ?array
    {
        $challenge = $this->request->getSession()->read($key);
        $this->request->getSession()->delete($key);
        if (!is_array($challenge) || !isset($challenge['created_at']) || time() - (int)$challenge['created_at'] > WebauthnService::CHALLENGE_TTL) {
            return null;
        }

        return $challenge;
    }

    /** @param array<string, mixed> $payload */
    private function json(array $payload, int $status = 200): Response
    {
        return $this->response->withStatus($status)->withType('application/json')->withStringBody((string)json_encode($payload));
    }

    private function allowSessionAttempt(string $key, int $limit, int $windowSeconds): bool
    {
        $now = time();
        $attempts = (array)$this->request->getSession()->read($key);
        $attempts = array_values(array_filter($attempts, static fn(mixed $value): bool => is_int($value) && $value > $now - $windowSeconds));
        if (count($attempts) >= $limit) {
            return false;
        }
        $attempts[] = $now;
        $this->request->getSession()->write($key, $attempts);

        return true;
    }
}
