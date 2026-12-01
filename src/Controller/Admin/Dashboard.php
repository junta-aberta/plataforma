<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Core\Auth\Roles;

/**
 * Home page of the management area (/gestao).
 */
class Dashboard extends App {

/**
 * Home page of the management area (no features yet), with the "Sair" button.
 *
 * @return void
 */
    public function index(): void {
        $user = $this->_requireManagement();

        $this->_title('Gestão');
        $this->Form->get('Auth/Logout', ['action' => '/sair']);
        $this->set([
            'user' => $user,
            'roles' => Roles::labels(Roles::forUser((int)$user->id)),
        ]);
    }

}
