<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Orgaos\Controller;

use App\Controller\App;

/**
 * Orgaos (the freguesia's governing bodies): public pages.
 */
class Orgaos extends App {

/**
 * Landing page of the section (no content yet).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Órgãos');
    }

}
