<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;

class SessionController extends AppController
{
    public function switchUser(): Response
    {
        $this->request->allowMethod(['post']);

        $userId = (int)($this->request->getData('user_id') ?? 0);
        $returnUrl = (string)($this->request->getData('return_url') ?? '/');

        if ($userId > 0) {
            $this->request->getSession()->write(self::CURRENT_USER_SESSION_KEY, $userId);
            $this->Flash->success(__('Current user updated.'));
        } else {
            $this->request->getSession()->delete(self::CURRENT_USER_SESSION_KEY);
            $this->Flash->success(__('Current user cleared.'));
        }

        return $this->redirect($returnUrl !== '' ? $returnUrl : '/');
    }

    public function clearUser(): Response
    {
        $this->request->allowMethod(['post']);
        $this->request->getSession()->delete(self::CURRENT_USER_SESSION_KEY);
        $this->Flash->success(__('Current user cleared.'));

        return $this->redirect($this->referer('/'));
    }
}
