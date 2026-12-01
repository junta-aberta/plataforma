<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Requests\Controller;

use App\Controller\App;

/**
 * Requests: public pages.
 */
class Requests extends App {

/**
 * Landing page of the section (no content yet).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Pedidos');
    }

}
