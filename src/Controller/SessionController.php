<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\WebauthnService;
use Cake\Http\Exception\ForbiddenException;
use Cake\I18n\FrozenTime;
use Cake\Mailer\Mailer;
use Cake\Http\Response;
use Cake\Log\Log;
use Throwable;

class SessionController extends AppController
{
    private const AUTHENTICATION_SESSION_KEY = 'Orbit.webauthnAuthentication';

    public function login(): ?Response
    {
        if ($this->currentUser() !== null) {
            return $this->redirect('/');
        }
        $hasAdmin = $this->fetchTable('UserPermissions')->exists(['role' => 'admin']);
        $email = (string)$this->request->getSession()->read('Orbit.loginEmail');
        $stageValue = $this->request->getSession()->read('Orbit.loginStage');
        $stage = $email === '' ? 'email' : ($stageValue !== null ? (string)$stageValue : 'method');
        $this->viewBuilder()->setLayout('login');
        $this->set(compact('hasAdmin', 'email', 'stage'));
        return null;
    }

    public function identify(): Response
    {
        $this->request->allowMethod(['post']);
        $this->request->getSession()->write('Orbit.loginEmail', mb_strtolower(trim((string)$this->request->getData('email'))));
        $this->request->getSession()->write('Orbit.loginStage', 'method');
        return $this->redirect(['action' => 'login']);
    }

    public function changeEmail(): Response
    {
        $this->request->allowMethod(['post']);
        $this->request->getSession()->delete('Orbit.loginEmail');
        $this->request->getSession()->delete('Orbit.loginStage');

        return $this->redirect(['action' => 'login']);
    }

    public function chooseMethod(): Response
    {
        $this->request->allowMethod(['post']);
        $this->request->getSession()->write('Orbit.loginStage', 'method');

        return $this->redirect(['action' => 'login']);
    }

    public function setupAdmin(): Response
    {
        $this->request->allowMethod(['post']);
        if ($this->fetchTable('UserPermissions')->exists(['role' => 'admin'])) {
            throw new \Cake\Http\Exception\ForbiddenException();
        }
        $data = $this->request->getData();
        $users = $this->fetchTable('Users');
        $user = $users->newEntity($data, ['fields' => ['first_name', 'last_name', 'email']]);
        $saved = $users->getConnection()->transactional(function () use ($users, $user): bool {
            if (!$users->save($user)) return false;
            return (bool)$this->fetchTable('UserPermissions')->save($this->fetchTable('UserPermissions')->newEntity(['user_id' => $user->id, 'role' => 'admin']));
        });
        if (!$saved) { $this->Flash->error(__('Impossible de créer le compte administrateur.')); return $this->redirect(['action' => 'login']); }
        $this->request->getSession()->renew();
        $this->request->getSession()->write(self::CURRENT_USER_SESSION_KEY, $user->id);
        return $this->redirect('/');
    }

    public function requestCode(): Response
    {
        $this->request->allowMethod(['post']);
        $email = mb_strtolower(trim((string)$this->request->getData('email')));
        if ($email === '') {
            $email = (string)$this->request->getSession()->read('Orbit.loginEmail');
        }
        $user = $this->fetchTable('Users')->find()->where(['email' => $email])->first();
        if ($user !== null) {
            $recentCodes = $this->fetchTable('LoginCodes')->find()
                ->where(['user_id' => $user->id, 'created_at >=' => FrozenTime::now()->subMinutes(15)])
                ->count();
            if ($recentCodes < 5) {
                $code = (string)random_int(100000, 999999);
                $this->fetchTable('LoginCodes')->getConnection()->execute('UPDATE login_codes SET used_at = NOW() WHERE user_id = :id AND used_at IS NULL', ['id' => $user->id]);
                $this->fetchTable('LoginCodes')->insertQuery()->insert(['user_id', 'code_hash', 'expires_at'])->values(['user_id' => $user->id, 'code_hash' => password_hash($code, PASSWORD_DEFAULT), 'expires_at' => FrozenTime::now()->addMinutes(10)])->execute();
                (new Mailer('default'))->setTo($user->email)->setSubject('Votre code Orbit')->setEmailFormat('text')->deliver('Votre code de connexion Orbit est : ' . $code . "\nIl expire dans 10 minutes.");
            } else {
                Log::warning(sprintf('Login code rate limit reached for user %d.', $user->id));
            }
        }
        $this->request->getSession()->write('Orbit.loginEmail', $email);
        $this->request->getSession()->write('Orbit.loginStage', 'code');
        $this->Flash->success(__('Si cette adresse est autorisée, un code vient d’être envoyé.'));
        return $this->redirect(['action' => 'login']);
    }

    public function verifyCode(): Response
    {
        $this->request->allowMethod(['post']);
        $email = (string)$this->request->getSession()->read('Orbit.loginEmail');
        $user = $this->fetchTable('Users')->find()->where(['email' => $email])->first();
        $entry = $user ? $this->fetchTable('LoginCodes')->find()->where(['user_id' => $user->id, 'used_at IS' => null, 'expires_at >' => FrozenTime::now()])->orderByDesc('id')->first() : null;
        if ($entry === null || $entry->attempts >= 5 || !password_verify((string)$this->request->getData('code'), $entry->code_hash)) {
            if ($entry) $this->fetchTable('LoginCodes')->updateAll(['attempts' => $entry->attempts + 1], ['id' => $entry->id]);
            $this->Flash->error(__('Code invalide ou expiré.'));
            return $this->redirect(['action' => 'login']);
        }
        $this->fetchTable('LoginCodes')->updateAll(['used_at' => FrozenTime::now()], ['id' => $entry->id]);
        $this->request->getSession()->renew();
        $this->request->getSession()->write(self::CURRENT_USER_SESSION_KEY, $user->id);
        return $this->redirect('/');
    }

    public function webauthnOptions(): Response
    {
        $this->request->allowMethod(['post']);
        if (!$this->allowSessionAttempt('Orbit.webauthnOptionRate', 10, 300)) {
            return $this->json(['success' => false, 'message' => __('Trop de tentatives. Réessayez dans quelques minutes.')], 429);
        }
        $email = (string)$this->request->getSession()->read('Orbit.loginEmail');
        $user = $this->fetchTable('Users')->find()->where(['email' => $email])->first();
        if ($user === null) {
            return $this->json(['success' => false, 'message' => __('Impossible de préparer la connexion par clé.')], 422);
        }

        try {
            $webauthn = new WebauthnService();
            $rows = $this->fetchTable('WebauthnCredentials')->find()->where(['user_id' => $user->id])->all();
            $records = [];
            foreach ($rows as $row) {
                $records[] = $webauthn->deserializeRecord((string)$row->credential_data);
            }
            if ($records === []) {
                return $this->json(['success' => false, 'message' => __('Impossible de préparer la connexion par clé.')], 422);
            }
            $options = $webauthn->requestOptions($records);
            $this->request->getSession()->write(self::AUTHENTICATION_SESSION_KEY, [
                'user_id' => (int)$user->id,
                'created_at' => time(),
                'attempts' => 0,
                'options' => $webauthn->serializeOptions($options),
            ]);

            return $this->json(['success' => true, 'publicKey' => $webauthn->optionsToArray($options)]);
        } catch (Throwable $exception) {
            Log::error('WebAuthn authentication options failed: ' . $exception->getMessage());

            return $this->json(['success' => false, 'message' => __('Impossible de préparer la connexion par clé.')], 422);
        }
    }

    public function webauthnVerify(): Response
    {
        $this->request->allowMethod(['post']);
        $challenge = $this->consumeAuthenticationChallenge();
        if ($challenge === null) {
            return $this->json(['success' => false, 'message' => __('La demande a expiré. Recommencez.')], 422);
        }

        try {
            $credentialJson = json_encode($this->request->getData('credential'), JSON_THROW_ON_ERROR);
            $webauthn = new WebauthnService();
            $credentialId = $webauthn->decodeCredentialId($credentialJson);
            $row = $this->fetchTable('WebauthnCredentials')->find()
                ->where(['user_id' => (int)$challenge['user_id'], 'credential_id' => $credentialId])
                ->first();
            if ($row === null) {
                throw new \RuntimeException('Unknown credential.');
            }
            $record = $webauthn->deserializeRecord((string)$row->credential_data);
            $options = $webauthn->deserializeRequestOptions((string)$challenge['options']);
            $validatedRecord = $webauthn->verifyAuthentication(
                $credentialJson,
                $record,
                $options,
                (int)$challenge['user_id']
            );
            $this->fetchTable('WebauthnCredentials')->updateAll([
                'credential_data' => $webauthn->serializeRecord($validatedRecord),
                'last_used_at' => FrozenTime::now(),
            ], ['id' => $row->id]);
            $session = $this->request->getSession();
            $session->renew();
            $session->write(self::CURRENT_USER_SESSION_KEY, (int)$challenge['user_id']);
            $session->delete('Orbit.loginEmail');
            $session->delete('Orbit.loginStage');
            Log::notice(sprintf('WebAuthn authentication succeeded for user %d.', $challenge['user_id']));

            return $this->json(['success' => true, 'redirect' => '/']);
        } catch (Throwable $exception) {
            Log::warning('WebAuthn authentication verification failed: ' . $exception->getMessage());

            return $this->json(['success' => false, 'message' => __('La clé d’accès n’a pas pu être vérifiée.')], 422);
        }
    }

    public function switchUser(): Response
    {
        $this->request->allowMethod(['post']);
        if (!$this->authenticatedUserIsAdmin()) throw new ForbiddenException();

        $userId = (int)($this->request->getData('user_id') ?? 0);
        $returnUrl = (string)($this->request->getData('return_url') ?? '/');

        if ($userId > 0) {
            if (!$this->fetchTable('Users')->exists(['id' => $userId])) throw new \Cake\Http\Exception\NotFoundException();
            $this->request->getSession()->write(self::IMPERSONATED_USER_SESSION_KEY, $userId);
            $this->Flash->success(__('Current user updated.'));
        } else {
            $this->request->getSession()->delete(self::IMPERSONATED_USER_SESSION_KEY);
            $this->Flash->success(__('Current user cleared.'));
        }

        return $this->redirect($returnUrl !== '' ? $returnUrl : '/');
    }

    public function clearUser(): Response
    {
        $this->request->allowMethod(['post']);
        $this->request->getSession()->delete(self::CURRENT_USER_SESSION_KEY);
        $this->request->getSession()->delete(self::IMPERSONATED_USER_SESSION_KEY);
        $this->Flash->success(__('Vous êtes déconnecté.'));

        return $this->redirect($this->referer('/'));
    }

    /** @return array<string, mixed>|null */
    private function consumeAuthenticationChallenge(): ?array
    {
        $key = self::AUTHENTICATION_SESSION_KEY;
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
