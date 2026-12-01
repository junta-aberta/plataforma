<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Notices\Controller;

use App\Controller\App;

/**
 * Notices: public pages.
 */
class Notices extends App {

/**
 * Landing page of the section (no content yet).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Avisos');
    }

}
