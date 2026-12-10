<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Auth\LoginService;
use App\Core\Auth\Middleware\TenantSession;
use App\Core\Auth\PasswordPolicy;
use App\Core\Auth\PasswordSetup;
use App\Core\Auth\Registration;
use App\Core\Auth\Roles;
use App\Core\Auth\UserSession;
use BadRequestException;
use MethodNotAllowedException;
use Nata\ORM\Entity;

/**
 * Login, logout and password setup of the accounts of a tenant.
 *
 * LoginService checks the credentials (and audits); the session is opened
 * here, with the Auth component. Forms of the Nata form builder (src/Form/Auth).
 */
class Auth extends App {

/**
 * Session key of the notice "the password was set", shown once by the login.
 *
 * @var string
 */
    public const PASSWORD_SET_KEY = 'Login.password_set';

/**
 * Forms with CSRF protection; pages never cached; every action is public.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
        $this->Auth->allow(['login', 'logout', 'setPassword', 'register', 'registerSent']);

        return $result;
    }

/**
 * Login form and login attempt. Every failure shows the same message.
 *
 * @return \Nata\Http\Response|null
 */
    public function login() {
        $this->_title('Entrar');
        $session = $this->request->getSession();
        $this->set('password_set', (bool)$session->read(self::PASSWORD_SET_KEY));
        $session->delete(self::PASSWORD_SET_KEY);

        $form = $this->Form->get('Auth/Login');
        if (!$form->isValid()) {
            return null;
        }

        $user = (new LoginService())->login((string)$form->data('email'), (string)$form->data('password'), $this->request->clientIp());
        if ($user === null) {
            $form->formError(LoginService::FAILURE_MESSAGE);

            return null;
        }
        $this->_startSession($user);

        return $this->_redirectTo($this->_afterLoginUrl($user));
    }

/**
 * 'Criar conta ou recuperar o acesso': sends a link to set the password
 * (Registration). The answer is the same whether the email has an account or not.
 *
 * @return \Nata\Http\Response|null
 */
    public function register() {
        $this->_title('Criar conta ou recuperar o acesso');
        $form = $this->Form->get('Auth/Register');
        if ($this->_trapsBot($form, 'auth.register')) {
            return $this->_redirectTo('/criar-conta/enviado');
        }
        if (!$form->isValid()) {
            return null;
        }
        if (!(new Registration())->request((string)$form->data('name'), (string)$form->data('email'), $this->request->clientIp())) {
            $form->formError('Demasiados pedidos a partir desta ligação. Tente de novo daqui a uma hora.');

            return null;
        }

        return $this->_redirectTo('/criar-conta/enviado');
    }

/**
 * Page after a registration request ('Verifique o seu email').
 *
 * @return void
 */
    public function registerSent(): void {
        $this->_title('Verifique o seu email');
    }

/**
 * Ends the session (the "Sair" button: POST only, with CSRF).
 *
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 * @throws \BadRequestException A POST without the logout form.
 */
    public function logout() {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão "Sair".');
        }
        if (!$this->Form->get('Auth/Logout', ['action' => '/sair'])->isValid()) {
            throw new BadRequestException('Use o botão "Sair".');
        }
        (new LoginService())->logout($this->getAuthUser(), $this->request->clientIp());
        $this->_endSession();

        return $this->_redirectTo('/');
    }

/**
 * Password setup through a single-use link. On success, the session ends and
 * the login page says that the password was set.
 *
 * @param string|null $token Token of the link.
 * @return \Nata\Http\Response|null
 */
    public function setPassword($token = null) {
        $this->_title('Definir a palavra-passe');
        $token = (string)$token;
        $user = PasswordSetup::userForToken($token);
        $this->set(['valid' => $user !== null, 'email' => $user?->email]);
        if ($user === null) {
            return null;
        }

        $form = $this->Form->get('Auth/SetPassword', ['data' => ['username' => (string)$user->email]]);
        if (!$form->isValid()) {
            return null;
        }

        $password = (string)$form->data('password');
        $policyError = PasswordPolicy::error($password, (string)$user->email);
        if ($policyError !== null) {
            $form->fieldError('password', $policyError);

            return null;
        }
        if ($password !== (string)$form->data('password_confirmation')) {
            $form->fieldError('password_confirmation', 'As duas palavras-passe não coincidem.');

            return null;
        }
        $error = PasswordSetup::setPassword($token, $password, $this->request->clientIp());
        if ($error !== null) {
            $form->formError($error);

            return null;
        }

        $this->_endSession();
        $this->request->getSession()->write(self::PASSWORD_SET_KEY, true);

        return $this->_redirectTo('/entrar');
    }

/**
 * Where a login goes: the page that asked for it (Auth.redirect, kept by the
 * Auth component when it sent the user to the login), else the management
 * area for a management role and the home page for a fregues.
 *
 * @param \Nata\ORM\Entity $user User.
 * @return string Path.
 */
    protected function _afterLoginUrl(Entity $user): string {
        $session = $this->request->getSession();
        $requested = $session->read('Auth.redirect');
        $session->delete('Auth.redirect');
        if (is_string($requested) && preg_match('#^/(?!/)[^\\\\]*$#', $requested) && !str_starts_with($requested, '/entrar')) {
            return $requested;
        }
        $isManagement = array_intersect(Roles::MANAGEMENT, Roles::forUser((int)$user->id)) !== [];

        return $isManagement ? '/gestao' : '/';
    }

/**
 * Opens the session of a user whose credentials were accepted: Auth::setUser()
 * (new session id, against session fixation), the instants of the session and
 * the binding to the tenant.
 *
 * @param \Nata\ORM\Entity $user User.
 * @return void
 */
    protected function _startSession(Entity $user): void {
        $session = $this->request->getSession();
        $this->Auth->setUser($user);
        TenantSession::bind($session);
        UserSession::start($session);
        $this->_authUser = $user;
        $this->_authUserLoaded = true;
    }

/**
 * Ends the session (Auth::logout() renews the session id).
 *
 * @return void
 */
    protected function _endSession(): void {
        $this->Auth->logout();
        UserSession::forget($this->request->getSession());
        $this->_authUser = null;
    }

}
