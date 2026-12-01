<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Controller\App as BaseApp;
use App\Core\Auth\Roles;
use ForbiddenException;
use Nata\ORM\Entity;

/**
 * Base controller of the management area (back-office, /gestao) of a tenant:
 * only for staff, executivo and junta admins.
 *
 * No action is public: without a session, the Auth component redirects to the
 * login. Every action starts with _requireManagement(), which refuses (403)
 * an authenticated user without a management role (a fregues). The area uses
 * the tenant's public layout (templates/http/layout.tpl, found through the
 * parent folders of templates/http/Admin).
 */
class App extends BaseApp {

/**
 * CSRF protection; pages never cached.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->loadComponent('Csrf');
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);

        return $result;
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
