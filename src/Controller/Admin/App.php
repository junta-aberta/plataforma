<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Controller\App as BaseApp;
use App\Core\Auth\Roles;
use App\Core\Features\Features;
use App\Core\Inbox\InboxTypes;
use ForbiddenException;
use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * Base controller of the management area (back-office, /gestao) of a tenant,
 * also of the management controllers of the modules (Domain/<Module>/src/
 * Controller/Admin): only for staff, executivo and junta admins.
 *
 * No action is public: without a session, the Auth component redirects to the
 * login. With a session, beforeFilter() refuses (403) a user without a
 * management role (a fregues) before any action runs. The area has its own
 * layout (templates/http/Admin/layout.tpl, found first for the 'admin' prefix),
 * with the tenant identity, the menu of the enabled modules and the "Sair" button.
 */
class App extends BaseApp {

/**
 * CSRF protection; pages never cached; management role required.
 *
 * @return mixed
 * @throws \ForbiddenException Logged in without a management role.
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->loadComponent('Csrf');
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
        if ($this->getAuthUser() !== null) {
            $this->_requireManagement();
        }

        return $result;
    }

/**
 * The layout's variables: the user and the management menu (the logout form
 * comes from the base App).
 *
 * @return mixed
 */
    public function beforeRender() {
        if (!$this->_rendersJson()) {
            $user = $this->getAuthUser();
            if ($user !== null) {
                $this->set([
                    'admin_user' => $user,
                    'admin_menu' => self::menu((string)parse_url((string)$this->request->here(), PHP_URL_PATH), $this->_isJuntaAdmin()),
                ]);
            }
        }

        return parent::beforeRender();
    }

/**
 * Management menu: the home of the area, the inbox (when a module with
 * requests is on) and one entry per enabled feature whose
 * module registered a management path (Features.adminUrls.<feature>, in the
 * module's bootstrap). `current` marks the entry of the current path (the
 * home only on itself; a module also on its sub-pages). A junta admin also
 * gets the accounts and the tenant's data.
 *
 * @param string $currentPath Path of the request.
 * @param bool $isJuntaAdmin Whether the user is a junta admin.
 * @return array<int, array{name: string, url: string, current: bool}>
 */
    public static function menu(string $currentPath = '', bool $isJuntaAdmin = false): array {
        $entries = [['name' => 'Painel', 'url' => '/gestao']];
        if (InboxTypes::enabled() !== []) {
            $entries[] = ['name' => 'Pedidos', 'url' => '/gestao/pedidos'];
        }
        $names = Features::available();
        foreach ((array)Configure::read('Features.adminUrls') as $feature => $url) {
            if (isset($names[$feature]) && Features::enabled($feature)) {
                $entries[] = ['name' => $names[$feature], 'url' => (string)$url];
            }
        }
        if ($isJuntaAdmin) {
            $entries[] = ['name' => 'Utilizadores', 'url' => '/gestao/utilizadores'];
            $entries[] = ['name' => 'Dados da freguesia', 'url' => '/gestao/freguesia'];
            $entries[] = ['name' => 'Informação legal', 'url' => '/gestao/informacao'];
        }

        $menu = [];
        foreach ($entries as $entry) {
            $isHome = $entry['url'] === '/gestao';
            $entry['current'] = $currentPath === $entry['url'] || (!$isHome && str_starts_with($currentPath, $entry['url'] . '/'));
            $menu[] = $entry;
        }

        return $menu;
    }

/**
 * Logged-in user with a management role.
 *
 * @return \Nata\ORM\Entity
 * @throws \ForbiddenException Without a session (never reached: the Auth component redirects first) or without a management role.
 */
    protected function _requireManagement(): Entity {
        $user = $this->getAuthUser();
        if ($user === null || array_intersect(Roles::MANAGEMENT, Roles::forUser((int)$user->id)) === []) {
            throw new ForbiddenException('Sem acesso à gestão.');
        }

        return $user;
    }

/**
 * Whether the logged-in user is a junta admin.
 *
 * @return bool
 */
    protected function _isJuntaAdmin(): bool {
        $user = $this->getAuthUser();

        return $user !== null && in_array(Roles::JUNTA_ADMIN, Roles::forUser((int)$user->id), true);
    }

/**
 * Logged-in junta admin.
 *
 * @return \Nata\ORM\Entity
 * @throws \ForbiddenException Not a junta admin.
 */
    protected function _requireJuntaAdmin(): Entity {
        if (!$this->_isJuntaAdmin()) {
            throw new ForbiddenException('Só o administrador da junta pode fazer isto.');
        }

        return $this->getAuthUser();
    }

}
