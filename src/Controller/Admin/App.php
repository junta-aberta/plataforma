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
 * Session key of the message shown once after an action (saved, deleted).
 *
 * @var string
 */
    public const FLASH_KEY = 'Admin.flash';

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
 * The layout's variables: the user, the management menu and the logout form.
 *
 * @return mixed
 */
    public function beforeRender() {
        if (!$this->_rendersJson()) {
            $user = $this->getAuthUser();
            if ($user !== null) {
                $this->Form->get('Auth/Logout', ['action' => '/sair']);
                $this->set([
                    'admin_user' => $user,
                    'admin_menu' => self::menu((string)parse_url((string)$this->request->here(), PHP_URL_PATH)),
                ]);
            }
        }

        return parent::beforeRender();
    }

/**
 * Management menu: the home of the area and one entry per enabled feature whose
 * module registered a management path (Features.adminUrls.<feature>, in the
 * module's bootstrap). `current` marks the entry of the current path (the
 * home only on itself; a module also on its sub-pages).
 *
 * @param string $currentPath Path of the request.
 * @return array<int, array{name: string, url: string, current: bool}>
 */
    public static function menu(string $currentPath = ''): array {
        $entries = [['name' => 'Painel', 'url' => '/gestao']];
        $names = Features::available();
        foreach ((array)Configure::read('Features.adminUrls') as $feature => $url) {
            if (isset($names[$feature]) && Features::enabled($feature)) {
                $entries[] = ['name' => $names[$feature], 'url' => (string)$url];
            }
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
 * Message shown once on the next management page (e.g. "Notícia guardada.").
 *
 * @param string $message Message (pt-PT).
 * @return void
 */
    protected function _putFlash(string $message): void {
        $this->request->getSession()->write(self::FLASH_KEY, $message);
    }

/**
 * The pending message, removed from the session.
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

}
