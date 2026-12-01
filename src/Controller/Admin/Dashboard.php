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
 * Home page of the management area (no features yet).
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $user = $this->_requireManagement();
        if ($user === null) {
            return $this->response;
        }

        $this->_title('Gestão');
        $this->set([
            'user' => $user,
            'roles' => Roles::labels(Roles::forUser((int)$user->id)),
        ]);

        return null;
    }

}
