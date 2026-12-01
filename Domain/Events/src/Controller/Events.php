<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Events\Controller;

use App\Controller\App;

/**
 * Events (agenda): public pages.
 */
class Events extends App {

/**
 * Landing page of the section (no content yet).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Agenda');
    }

}
