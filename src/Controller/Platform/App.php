<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Platform;

use App\Controller\App as BaseApp;
use App\Controller\Traits\FormRendering;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Auth\Platform\PlatformLogin;
use App\Core\Http\PageNumbers;
use App\Core\Theme\TenantColors;
use Nata\ORM\Query;
use Nata\Controller\Controller;
use Nata\ORM\Entity;

/**
 * Base controller of the platform administration (at the root of the
 * platform host, without a tenant).
 *
 * Authentication is NataPHP's Auth component, with its own session key
 * (PlatformLogin::SESSION_KEY) and login (/entrar): every action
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
 * Session key of the message shown after a redirect.
 *
 * @var string
 */
    public const FLASH_KEY = 'Platform.flash';

/**
 * Colours of the platform identity (petroleum and aqua green), used as the
 * --tenant-* variables of its pages (buttons, links, the menu line).
 *
 * @var string
 */
    public const PRIMARY_COLOR = '#0c302d';

/**
 * Secondary colour of the platform identity.
 *
 * @var string
 */
    public const SECONDARY_COLOR = '#1a8273';

/**
 * View helpers added to Nata's defaults (Content: dates).
 *
 * @var array
 */
    public $helpers = ['Content'];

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
            'platform_admin' => $this->_admin,
            'platform_menu' => $this->_admin === null ? [] : self::menu((string)parse_url((string)$this->request->here(), PHP_URL_PATH)),
            'platform_css' => TenantColors::css(TenantColors::calculate(self::PRIMARY_COLOR, self::SECONDARY_COLOR)['variables']),
            'csrf_token' => (string)($this->request->params['_csrfToken'] ?? ''),
        ]);
        if ($this->_admin !== null) {
            $this->Form->get('Auth/Logout', ['action' => '/sair']);
        }

        return parent::beforeRender();
    }

/**
 * Menu of the platform administration, with the current entry (the home only
 * on itself; a section also on its sub-pages).
 *
 * @param string $currentPath Path of the request.
 * @return array<int, array{name: string, url: string, current: bool}>
 */
    public static function menu(string $currentPath): array {
        $menu = [];
        foreach (['Painel' => '/', 'Freguesias' => '/freguesias', 'Campanhas' => '/campanhas', 'Auditoria' => '/auditoria'] as $name => $url) {
            $current = $url === '/' ? in_array($currentPath, ['', '/'], true) : ($currentPath === $url || str_starts_with($currentPath, $url . '/'));
            $menu[] = ['name' => $name, 'url' => $url, 'current' => $current];
        }

        return $menu;
    }

/**
 * Global authorization of the platform administrator of the session (password
 * and 2FA), to act on the freguesias; every use goes to the audit_log.
 *
 * @return \App\Core\Auth\GlobalAuthorization
 */
    protected function _authorization(): GlobalAuthorization {
        return GlobalAuthorization::forPlatformAdmin($this->request->getSession(), $this->_login);
    }

/**
 * Keeps a message for the next page (after a redirect).
 *
 * @param string $message Message (pt-PT).
 * @return void
 */
    protected function _putFlash(string $message): void {
        $this->request->getSession()->write(self::FLASH_KEY, $message);
    }

/**
 * The message kept for this page, once.
 *
 * @return string|null
 */
    protected function _takeFlash(): ?string {
        $session = $this->request->getSession();
        $message = $session->read(self::FLASH_KEY);
        $session->delete(self::FLASH_KEY);

        return is_string($message) && $message !== '' ? $message : null;
    }

/**
 * Paginates a list of the administration (25 per page, ?page=) and sets
 * $pagination for shared/_pagination.tpl.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param string $queryString Other parameters of the list (e.g. "estado=ativas"), already encoded.
 * @param int $perPage Rows per page.
 * @return array<int, \Nata\ORM\Entity>
 */
    protected function _paginateList(Query $query, string $queryString = '', int $perPage = 25): array {
        $this->paginate = ['limit' => $perPage, 'maxLimit' => $perPage, 'whitelist' => ['page']];
        $rows = $this->paginate($query)->toArray();
        $paging = $this->request->paging[$query->repository()->alias()] ?? [];
        $page = (int)($paging['page'] ?? 1);
        $pages = max(1, (int)($paging['pageCount'] ?? 1));
        $this->set('pagination', [
            'page' => $page,
            'pages' => $pages,
            'total' => (int)($paging['count'] ?? 0),
            'previous' => !empty($paging['prevPage']) ? $page - 1 : null,
            'next' => !empty($paging['nextPage']) ? $page + 1 : null,
            'numbers' => PageNumbers::window($page, $pages),
            'path' => (string)parse_url((string)$this->request->here(), PHP_URL_PATH),
            'query' => $queryString,
        ]);

        return $rows;
    }

/**
 * Page title: "<page> · Junta Aberta".
 *
 * @param string $page Title of the page.
 * @return void
 */
    protected function _title(string $page): void {
        $this->title($page, 'Junta Aberta');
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
