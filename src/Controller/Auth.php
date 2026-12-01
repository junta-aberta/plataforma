<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Auth\LoginService;
use App\Core\Auth\PasswordSetup;
use App\Core\Auth\Roles;
use App\Core\Auth\UserSession;
use MethodNotAllowedException;

/**
 * Login, logout and password setup of the accounts of a tenant.
 */
class Auth extends App {

/**
 * Forms with CSRF protection; pages never cached.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->loadComponent('Csrf');
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);

        return parent::beforeFilter();
    }

/**
 * Login form and login attempt.
 *
 * @return \Nata\Http\Response|null
 */
    public function login() {
        $this->_title('Entrar');
        $session = $this->request->getSession();
        $this->set(['error' => null, 'email' => '']);

        if (!$this->request->is('post')) {
            return null;
        }

        $email = (string)$this->request->data('email');
        $user = (new LoginService())->login($email, (string)$this->request->data('password'), (string)$this->request->clientIp(), $session);
        if ($user === null) {
            $this->set(['error' => LoginService::FAILURE_MESSAGE, 'email' => $email]);

            return null;
        }

        $isManagement = array_intersect(Roles::MANAGEMENT, Roles::forUser((int)$user->id)) !== [];

        return $this->_redirectTo($isManagement ? '/gestao' : '/');
    }

/**
 * Ends the session (POST only, with CSRF).
 *
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function logout() {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão "Sair".');
        }
        (new LoginService())->logout($this->request->getSession(), (string)$this->request->clientIp());

        return $this->_redirectTo('/');
    }

/**
 * Password setup through a single-use link.
 *
 * @param string|null $token Token of the link.
 * @return void
 */
    public function setPassword($token = null): void {
        $this->_title('Definir a palavra-passe');
        $token = (string)$token;
        $user = PasswordSetup::userForToken($token);
        $this->set(['valid' => $user !== null, 'password_set' => false, 'error' => null, 'email' => $user?->email]);

        if ($user === null || !$this->request->is('post')) {
            return;
        }

        $password = (string)$this->request->data('password');
        if ($password !== (string)$this->request->data('password_confirmation')) {
            $this->set('error', 'As duas palavras-passe não coincidem.');

            return;
        }
        $error = PasswordSetup::setPassword($token, $password, (string)$this->request->clientIp());
        $this->set(['error' => $error, 'password_set' => $error === null]);
        if ($error === null) {
            UserSession::end($this->request->getSession());
        }
    }

/**
 * Redirects (303 after a POST).
 *
 * @param string $url Path.
 * @return \Nata\Http\Response
 */
    protected function _redirectTo(string $url) {
        $this->redirect($url, 303, false);

        return $this->response;
    }

}
