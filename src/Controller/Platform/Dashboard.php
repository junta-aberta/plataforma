<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Platform;

use ForbiddenException;

/**
 * Home page of the platform administration (/plataforma).
 */
class Dashboard extends App {

/**
 * Home page of the administration, with the "Sair" button (only with password
 * and 2FA: without them, the Auth component redirects to the login).
 *
 * @return void
 * @throws \ForbiddenException Without an authenticated administrator (never reached: the Auth component redirects first).
 */
    public function index(): void {
        if ($this->_admin === null) {
            throw new ForbiddenException('Sem sessão.');
        }
        $this->title('Administração da plataforma');
        $this->Form->get('Auth/Logout', ['action' => '/plataforma/sair']);
        $this->set('admin', $this->_admin);
    }

}
