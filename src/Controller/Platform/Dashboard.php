<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Platform;

/**
 * Home page of the platform administration (/plataforma).
 */
class Dashboard extends App {

/**
 * Home page of the administration.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $admin = $this->_login->authenticated($this->request->getSession());
        if ($admin === null) {
            return $this->_redirectTo('/plataforma/entrar');
        }
        $this->title('Administração da plataforma');
        $this->set('admin', $admin);

        return null;
    }

}
