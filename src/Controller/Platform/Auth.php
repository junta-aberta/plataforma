<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Platform;

use App\Core\Auth\LoginService;
use App\Core\Auth\Platform\PlatformLogin;
use BadRequestException;
use MethodNotAllowedException;
use Nata\ORM\Entity;

/**
 * Login of the platform administrators: password, 2FA code, mandatory 2FA
 * setup and logout. The session is only opened (Auth::setUser()) after the
 * second factor. Forms of the Nata form builder (src/Form/Platform).
 */
class Auth extends App {

/**
 * Message of a wrong code.
 *
 * @var string
 */
    public const INVALID_CODE_MESSAGE = 'Este código não corresponde. Confirme-o e escreva-o outra vez.';

/**
 * Every step of the login is public, and so is the redirect of the old
 * addresses (the page it leads to asks for the login itself).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['login', 'verify', 'setup2fa', 'logout', 'oldAddress']);

        return $result;
    }

/**
 * Old address of a page (/plataforma/..., before the administration moved to
 * the root of its host): a permanent redirect to the same page, with the same
 * query string. Always a path of this host.
 *
 * @param string ...$segments Path after /plataforma.
 * @return \Nata\Http\Response
 */
    public function oldAddress(string ...$segments) {
        $path = '/' . implode('/', array_map('rawurlencode', array_filter($segments, fn (string $segment): bool => $segment !== '')));
        $query = (string)parse_url((string)$this->request->here(), PHP_URL_QUERY);
        $this->redirect($path . ($query === '' ? '' : '?' . $query), 301, false);

        return $this->response;
    }

/**
 * First step: email and password. Every failure shows the same message.
 *
 * @return \Nata\Http\Response|null
 */
    public function login() {
        $this->title('Entrar · Administração da plataforma');
        $form = $this->Form->get('Platform/Login');
        if (!$form->isValid()) {
            return null;
        }

        $step = $this->_login->login((string)$form->data('email'), (string)$form->data('password'), $this->request->clientIp(), $this->request->getSession());
        if ($step === null) {
            $form->formError(LoginService::FAILURE_MESSAGE);

            return null;
        }

        return $this->_redirectTo($step === PlatformLogin::SETUP_2FA ? '/configurar-2fa' : '/verificar');
    }

/**
 * Second step: code of the authenticator app (or a recovery code).
 *
 * @return \Nata\Http\Response|null
 */
    public function verify() {
        $session = $this->request->getSession();
        $platformAdmin = $this->_login->inStep($session, PlatformLogin::PENDING_2FA);
        if ($platformAdmin === null) {
            return $this->_redirectTo('/entrar');
        }
        $this->title('Verificação · Administração da plataforma');
        $form = $this->Form->get('Platform/Code');
        if (!$form->isValid()) {
            return null;
        }

        if ($this->_login->verifyCode((string)$form->data('code'), $this->request->clientIp(), $session)) {
            $this->_startSession($platformAdmin);

            return $this->_redirectTo('/');
        }
        if ($this->_login->inStep($session, PlatformLogin::PENDING_2FA) === null) {
            return $this->_redirectTo('/entrar');
        }
        $form->fieldError('code', self::INVALID_CODE_MESSAGE);

        return null;
    }

/**
 * Mandatory 2FA setup (first access). The recovery codes are shown once, on the
 * page of the confirmation: this form is a plain POST (not AJAX).
 *
 * @return \Nata\Http\Response|null
 */
    public function setup2fa() {
        $session = $this->request->getSession();
        $platformAdmin = $this->_login->inStep($session, PlatformLogin::SETUP_2FA);
        if ($platformAdmin === null) {
            return $this->_redirectTo('/entrar');
        }
        $this->title('Configurar a verificação em dois passos · Administração da plataforma');
        $this->set('recovery_codes', null);
        $form = $this->Form->get('Platform/Code');
        $form->ajax(false);

        if ($form->isValid()) {
            $recoveryCodes = $this->_login->confirmSetup((string)$form->data('code'), $this->request->clientIp(), $session);
            if ($recoveryCodes !== null) {
                $this->_startSession($platformAdmin);
                $this->set('recovery_codes', $recoveryCodes);

                return null;
            }
            if ($this->_login->inStep($session, PlatformLogin::SETUP_2FA) === null) {
                return $this->_redirectTo('/entrar');
            }
            $form->fieldError('code', self::INVALID_CODE_MESSAGE);
        }

        $this->set('setup', $this->_login->startSetup($session));

        return null;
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
        $this->_login->logout($this->request->getSession(), $this->request->clientIp());
        $this->Auth->logout();

        return $this->_redirectTo('/entrar');
    }

/**
 * Opens the session after the second factor: Auth::setUser() (new session id)
 * and the second-factor marker.
 *
 * @param \Nata\ORM\Entity $platformAdmin Platform administrator.
 * @return void
 */
    protected function _startSession(Entity $platformAdmin): void {
        $this->Auth->setUser($platformAdmin);
        $this->_login->recordSecondFactor($this->request->getSession(), $platformAdmin);
        $this->_admin = $platformAdmin;
    }

}
