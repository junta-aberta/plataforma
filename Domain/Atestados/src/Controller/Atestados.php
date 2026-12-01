<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Atestados\Controller;

use App\Controller\App;

/**
 * Atestados: public pages.
 */
class Atestados extends App {

/**
 * Landing page of the section (no content yet).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Atestados');
    }

}
