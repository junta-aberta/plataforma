<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Platform;

use App\Controller\App as BaseApp;
use App\Controller\Traits\FormRendering;
use App\Core\Auth\Platform\PlatformLogin;
use Nata\Controller\Controller;
use Nata\ORM\Entity;

/**
 * Base controller of the platform administration (/plataforma, only on the
 * platform host, without a tenant).
 *
 * Authentication is NataPHP's Auth component, with its own session key
 * (PlatformLogin::SESSION_KEY) and login (/plataforma/entrar): every action
 * requires a logged-in administrator unless its controller lists it in
 * $this->Auth->allow(). Login with password and mandatory 2FA (TOTP): the
 * Auth user is only set after the second factor, and an Auth user without the
 * second-factor marker (PlatformLogin::authenticated()) is logged out here,
 * before the Auth component checks the action. It extends NataPHP's
 * controller, not the tenant's App, because there is no tenant here.
 */
class App extends Controller {

    use FormRendering;

/**
 * Login service.
 *
 * @var \App\Core\Auth\Platform\PlatformLogin
 */
    protected PlatformLogin $_login;

/**
 * Authenticated platform administrator (password and 2FA), or null.
 *
 * @var \Nata\ORM\Entity|null
 */
    protected ?Entity $_admin = null;

/**
 * Neutral platform layout (templates/http/Platform/layout.tpl), CSRF, the Auth
 * component and pages never cached.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->_login = new PlatformLogin();
        $this->loadComponent('Csrf');
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
        $this->viewBuilder()->layout('layout');
        $this->loadComponent('Auth', [
            'sessionKey' => PlatformLogin::SESSION_KEY,
            'loginAction' => [
                'plugin' => null,
                'prefix' => 'platform',
                'controller' => 'auth',
                'action' => 'login',
            ],
            'logoutAction' => [
                'plugin' => null,
                'prefix' => 'platform',
                'controller' => 'auth',
                'action' => 'logout',
            ],
        ]);
        $this->_admin = $this->_login->authenticated($this->request->getSession());
        if ($this->_admin === null && $this->Auth->user() !== null) {
            $this->Auth->logout();
        }

        return parent::beforeFilter();
    }

/**
 * View variables shared by every page (not in the JSON answer to an AJAX form
 * submission, which only carries the form).
 *
 * @return mixed
 */
    public function beforeRender() {
        if ($this->_rendersJson()) {
            return parent::beforeRender();
        }
        $this->set([
            'css_version' => BaseApp::assetVersion('css/app.css'),
            'asset_versions' => BaseApp::scriptVersions(),
        ]);

        return parent::beforeRender();
    }

/**
 * Redirects (303).
 *
 * @param string $url Path.
 * @return \Nata\Http\Response
 */
    protected function _redirectTo(string $url) {
        $this->redirect($url, 303, false);

        return $this->response;
    }

}
