<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Controller\App as BaseApp;
use App\Core\Auth\Roles;
use App\Core\Auth\UserSession;
use ForbiddenException;
use Nata\ORM\Entity;

/**
 * Base controller of the management area (back-office, /gestao) of a tenant:
 * only for staff, executivo and junta admins.
 *
 * Every action starts with _requireManagement(): NataPHP always invokes the
 * action, even after a redirect in beforeFilter(). The area uses the tenant's
 * public layout (templates/http/layout.tpl, found through the parent folders
 * of templates/http/Admin).
 */
class App extends BaseApp {

/**
 * CSRF protection; pages never cached.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->loadComponent('Csrf');
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);

        return parent::beforeFilter();
    }

/**
 * Logged-in user with a management role. Without a session, redirects to the
 * login (303) and returns null.
 *
 * @return \Nata\ORM\Entity|null
 * @throws \ForbiddenException User without a management role.
 */
    protected function _requireManagement(): ?Entity {
        $user = UserSession::current($this->request->getSession());
        if ($user === null) {
            $this->redirect('/entrar', 303, false);

            return null;
        }
        if (array_intersect(Roles::MANAGEMENT, Roles::forUser((int)$user->id)) === []) {
            throw new ForbiddenException('Sem acesso à gestão.');
        }

        return $user;
    }

}
