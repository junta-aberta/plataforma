<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Platform;

use App\Controller\App as BaseApp;
use App\Core\Auth\Platform\PlatformLogin;
use Nata\Controller\Controller;

/**
 * Base controller of the platform administration (/plataforma, only on the
 * platform host, without a tenant).
 *
 * Login with password and mandatory 2FA (TOTP); without 2FA set up, the setup
 * is the step after the login. Every action starts by checking the step of the
 * session: NataPHP always invokes the action. It extends NataPHP's controller,
 * not the tenant's App, because there is no tenant here.
 */
class App extends Controller {

/**
 * Login service.
 *
 * @var \App\Core\Auth\Platform\PlatformLogin
 */
    protected PlatformLogin $_login;

/**
 * Neutral platform layout (templates/http/Platform/layout.tpl), CSRF and
 * pages never cached.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->_login = new PlatformLogin();
        $this->loadComponent('Csrf');
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
        $this->viewBuilder()->layout('layout');

        return parent::beforeFilter();
    }

/**
 * View variables shared by every page.
 *
 * @return mixed
 */
    public function beforeRender() {
        $this->set([
            'csrf_token' => (string)($this->request->params['_csrfToken'] ?? ''),
            'css_version' => BaseApp::assetVersion('css/app.css'),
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
