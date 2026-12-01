<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Platform;

use App\Core\Auth\LoginService;
use App\Core\Auth\Platform\PlatformLogin;
use MethodNotAllowedException;

/**
 * Login of the platform administrators: password, 2FA code, mandatory 2FA
 * setup and logout.
 */
class Auth extends App {

/**
 * First step: email and password.
 *
 * @return \Nata\Http\Response|null
 */
    public function login() {
        $this->title('Entrar · Administração da plataforma');
        $this->set(['error' => null, 'email' => '']);
        if (!$this->request->is('post')) {
            return null;
        }

        $email = (string)$this->request->data('email');
        $step = $this->_login->login($email, (string)$this->request->data('password'), (string)$this->request->clientIp(), $this->request->getSession());
        if ($step === null) {
            $this->set(['error' => LoginService::FAILURE_MESSAGE, 'email' => $email]);

            return null;
        }

        return $this->_redirectTo($step === PlatformLogin::SETUP_2FA ? '/plataforma/configurar-2fa' : '/plataforma/verificar');
    }

/**
 * Second step: code of the authenticator app (or a recovery code).
 *
 * @return \Nata\Http\Response|null
 */
    public function verify() {
        $session = $this->request->getSession();
        if ($this->_login->inStep($session, PlatformLogin::PENDING_2FA) === null) {
            return $this->_redirectTo('/plataforma/entrar');
        }
        $this->title('Verificação · Administração da plataforma');
        $this->set('error', null);
        if (!$this->request->is('post')) {
            return null;
        }

        if ($this->_login->verifyCode((string)$this->request->data('code'), (string)$this->request->clientIp(), $session)) {
            return $this->_redirectTo('/plataforma');
        }
        if ($this->_login->inStep($session, PlatformLogin::PENDING_2FA) === null) {
            return $this->_redirectTo('/plataforma/entrar');
        }
        $this->set('error', 'Código inválido.');

        return null;
    }

/**
 * Mandatory 2FA setup (first access).
 *
 * @return \Nata\Http\Response|null
 */
    public function setup2fa() {
        $session = $this->request->getSession();
        if ($this->_login->inStep($session, PlatformLogin::SETUP_2FA) === null) {
            return $this->_redirectTo('/plataforma/entrar');
        }
        $this->title('Configurar a verificação em dois passos · Administração da plataforma');
        $this->set(['error' => null, 'recovery_codes' => null]);

        if ($this->request->is('post')) {
            $recoveryCodes = $this->_login->confirmSetup((string)$this->request->data('code'), (string)$this->request->clientIp(), $session);
            if ($recoveryCodes !== null) {
                $this->set('recovery_codes', $recoveryCodes);

                return null;
            }
            if ($this->_login->inStep($session, PlatformLogin::SETUP_2FA) === null) {
                return $this->_redirectTo('/plataforma/entrar');
            }
            $this->set('error', 'Código inválido.');
        }

        $this->set('setup', $this->_login->startSetup($session));

        return null;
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
        $this->_login->logout($this->request->getSession(), (string)$this->request->clientIp());

        return $this->_redirectTo('/plataforma/entrar');
    }

}
