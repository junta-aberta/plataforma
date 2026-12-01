<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Controller\Traits\AuthUser;
use App\Controller\Traits\FormRendering;
use App\Core\Auth\UserSession;
use App\Core\Features\Features;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Core\Theme\TenantColors;
use Nata\Controller\Controller;
use Nata\Core\Configure;

/**
 * Base controller of every page (of the application and of the modules).
 *
 * Gives the views the tenant of the request ($tenant), the enabled features
 * ($features), the CSS variables of the tenant's colours ($tenant_css) and the
 * opening hours.
 *
 * Authentication is NataPHP's Auth component: every action requires a
 * logged-in user unless its controller lists it in $this->Auth->allow() (in its
 * beforeFilter(), after the parent's). The rules of the accounts (tenant,
 * expiry, active account) are applied by the AuthUser trait before the Auth
 * component checks the action.
 */
class App extends Controller {

    use AuthUser;
    use FormRendering;

/**
 * Before each action: pages depend on the tenant, never on a shared cache;
 * the Auth component (login at /entrar) and the authenticated user.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->response->header('Cache-Control', 'private, no-cache');
        $this->loadComponent('Auth', [
            'sessionKey' => UserSession::USER_KEY,
            'loginAction' => [
                'plugin' => null,
                'prefix' => false,
                'controller' => 'auth',
                'action' => 'login',
            ],
            'logoutAction' => [
                'plugin' => null,
                'prefix' => false,
                'controller' => 'auth',
                'action' => 'logout',
            ],
        ]);
        // Before the Auth component checks the action: an expired session is logged out here.
        $this->getAuthUser();

        return parent::beforeFilter();
    }

/**
 * Before rendering the view: the tenant's identity and features (not in the
 * JSON answer to an AJAX form submission, which only carries the form).
 *
 * @return mixed
 */
    public function beforeRender() {
        if ($this->_rendersJson()) {
            return parent::beforeRender();
        }
        $tenant = TenantContext::current();
        if (empty($this->title)) {
            $this->title((string)$tenant->name);
        }
        $this->set(self::tenantViewVars($tenant));
        $this->set('csrf_token', (string)($this->request->params['_csrfToken'] ?? ''));

        return parent::beforeRender();
    }

/**
 * View variables with the tenant's identity, used by the public layout (also
 * by the error pages of a tenant).
 *
 * The menu has one entry per enabled feature whose module registered its path
 * (Features.urls.<feature>, in the module's bootstrap).
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant of the request.
 * @return array<string, mixed>
 */
    public static function tenantViewVars(Tenant $tenant): array {
        $colors = TenantColors::calculate($tenant->primary_color, $tenant->secondary_color);

        $features = Features::map();
        $featureUrls = (array)Configure::read('Features.urls');
        $menu = [];
        foreach (Features::available() as $feature => $label) {
            if ($features[$feature] && isset($featureUrls[$feature])) {
                $menu[] = ['url' => (string)$featureUrls[$feature], 'name' => $label];
            }
        }

        return [
            'tenant' => $tenant,
            'tenant_css' => TenantColors::css($colors['variables']),
            'features' => $features,
            'menu' => $menu,
            'opening_hours' => $tenant->openingHoursLines(),
            'css_version' => self::assetVersion('css/app.css'),
            'asset_versions' => self::scriptVersions(),
        ];
    }

/**
 * Versions of the scripts of templates/http/shared/_scripts.tpl.
 *
 * @return array<string, string>
 */
    public static function scriptVersions(): array {
        return [
            'i18n' => self::assetVersion('i18n/pt.js'),
            'nata' => self::assetVersion('nata/nata.min.js'),
            'nata_form' => self::assetVersion('nata/nata.form.min.js'),
            'app_js' => self::assetVersion('js/junta-aberta.js'),
        ];
    }

/**
 * Version of an asset in public/ (its modification time), so that the URL
 * changes with every change and the asset can be cached for a year.
 *
 * @param string $path Path relative to public/.
 * @return string
 */
    public static function assetVersion(string $path): string {
        $file = ROOT . 'public' . DS . str_replace('/', DS, $path);

        return is_file($file) ? (string)filemtime($file) : '0';
    }

/**
 * Page title: "<page> · <tenant>".
 *
 * @param string $page Title of the page.
 * @return void
 */
    protected function _title(string $page): void {
        $this->title($page, (string)TenantContext::current()->name);
    }

}
