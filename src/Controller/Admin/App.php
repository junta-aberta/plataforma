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
use App\Core\Inbox\Inbox as InboxService;
use App\Core\Inbox\InboxTypes;
use App\Core\Inbox\Model\Table\InboxItems;
use App\Core\Social\FacebookClient;
use ForbiddenException;
use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * Base controller of the management area (back-office, /gestao) of a tenant,
 * also of the management controllers of the modules (plugins/<Module>/src/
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
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
        if ($this->getAuthUser() !== null) {
            $this->_requireManagement();
        }

        return $result;
    }

/**
 * Path whose menu entry is the current one, when it is not the page's own
 * (e.g. the page of a request, under "Pedidos"); null: the page's path.
 *
 * @var string|null
 */
    protected ?string $_menuPath = null;

/**
 * The layout's variables: the user (and the initials of the avatar), the
 * management menu and the number of open requests the user may see (the
 * badge of "Pedidos"); the logout form comes from the base App.
 *
 * @return mixed
 */
    public function beforeRender() {
        if (!$this->_rendersJson()) {
            $user = $this->getAuthUser();
            if ($user !== null) {
                $this->set([
                    'admin_user' => $user,
                    'admin_initials' => self::initials((string)$user->name),
                    'admin_menu' => self::menu($this->_menuPath ?? (string)parse_url((string)$this->request->here(), PHP_URL_PATH), $this->_isJuntaAdmin()),
                    'admin_open_requests' => InboxTypes::enabled() === [] ? 0 : InboxService::visibleTo((int)$user->id)->andWhere(['InboxItems.status IN' => InboxItems::OPEN])->count(),
                ]);
            }
        }

        return parent::beforeRender();
    }

/**
 * Groups of the management menu: key => name. A module says its group in
 * Features.adminGroups.<feature> (in its bootstrap; without one, 'content');
 * 'settings' holds the junta admin's pages.
 *
 * @var array<string, string>
 */
    public const MENU_GROUPS = [
        'content' => 'Conteúdos',
        'freguesia' => 'A freguesia',
        'services' => 'Serviços',
        'settings' => 'Configuração',
    ];

/**
 * Management menu: the home of the area and the inbox (when a module with
 * requests is on) at the top, then the groups (MENU_GROUPS) with one entry per
 * enabled feature whose module registered a management path
 * (Features.adminUrls.<feature>, in the module's bootstrap; named as the
 * feature or as Features.adminNames.<feature>), in the order of
 * the features. A junta admin also gets the accounts, the tenant's data, the opening hours and
 * the legal information. `current` marks the entry of the current path (the
 * home only on itself; a section also on its sub-pages) and its group; a
 * group without entries is left out.
 *
 * @param string $currentPath Path of the request.
 * @param bool $isJuntaAdmin Whether the user is a junta admin.
 * @return array{top: array<int, array{key: string, name: string, url: string, current: bool}>, groups: array<int, array{key: string, name: string, current: bool, items: array<int, array{name: string, url: string, current: bool}>}>}
 */
    public static function menu(string $currentPath = '', bool $isJuntaAdmin = false): array {
        $isCurrent = fn (string $url): bool => $currentPath === $url || ($url !== '/gestao' && str_starts_with($currentPath, $url . '/'));

        $top = [['key' => 'home', 'name' => 'Painel', 'url' => '/gestao']];
        if (InboxTypes::enabled() !== []) {
            $top[] = ['key' => 'inbox', 'name' => 'Pedidos', 'url' => '/gestao/pedidos'];
        }
        foreach ($top as $index => $entry) {
            $top[$index]['current'] = $isCurrent($entry['url']);
        }

        $entries = array_fill_keys(array_keys(self::MENU_GROUPS), []);
        $urls = (array)Configure::read('Features.adminUrls');
        foreach (Features::available() as $feature => $name) {
            if (isset($urls[$feature]) && Features::enabled($feature)) {
                $group = (string)(Configure::read('Features.adminGroups.' . $feature) ?? 'content');
                $entries[isset($entries[$group]) ? $group : 'content'][] = ['name' => (string)(Configure::read('Features.adminNames.' . $feature) ?? $name), 'url' => (string)$urls[$feature]];
            }
        }
        if ($isJuntaAdmin) {
            $entries['settings'][] = ['name' => 'Dados da freguesia', 'url' => '/gestao/freguesia'];
            $entries['settings'][] = ['name' => 'Horário', 'url' => '/gestao/horario'];
            $entries['settings'][] = ['name' => 'Informação legal', 'url' => '/gestao/informacao'];
            if (FacebookClient::isConfigured()) {
                $entries['settings'][] = ['name' => 'Facebook', 'url' => '/gestao/facebook'];
            }
            $entries['settings'][] = ['name' => 'Utilizadores', 'url' => '/gestao/utilizadores'];
            $entries['settings'][] = ['name' => 'Exportar dados', 'url' => '/gestao/exportar'];
        }

        $groups = [];
        foreach ($entries as $key => $items) {
            if ($items === []) {
                continue;
            }
            $current = false;
            foreach ($items as $index => $item) {
                $items[$index]['current'] = $isCurrent($item['url']);
                $current = $current || $items[$index]['current'];
            }
            $groups[] = ['key' => $key, 'name' => self::MENU_GROUPS[$key], 'current' => $current, 'items' => $items];
        }

        return ['top' => $top, 'groups' => $groups];
    }

/**
 * Shortcuts of the management home ("Nova notícia", ...): one per enabled
 * feature whose module registered one (Features.adminShortcuts.<feature>:
 * `label` and `url`), in the order of the features.
 *
 * @return array<int, array{label: string, url: string}>
 */
    public static function shortcuts(): array {
        $shortcuts = [];
        $registered = (array)Configure::read('Features.adminShortcuts');
        foreach (array_keys(Features::available()) as $feature) {
            if (isset($registered[$feature]) && Features::enabled($feature)) {
                $shortcuts[] = ['label' => (string)$registered[$feature]['label'], 'url' => (string)$registered[$feature]['url']];
            }
        }

        return $shortcuts;
    }

/**
 * Initials of a name for an avatar: the first letters of the first and the
 * last word ("Maria Exemplo" → "ME").
 *
 * @param string $name Name.
 * @return string
 */
    public static function initials(string $name): string {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words === []) {
            return '';
        }
        $initials = mb_substr($words[0], 0, 1);
        if (count($words) > 1) {
            $initials .= mb_substr($words[count($words) - 1], 0, 1);
        }

        return mb_strtoupper($initials);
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
