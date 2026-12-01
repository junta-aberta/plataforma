<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Controller;

use App\Controller\App;

/**
 * Services: public pages.
 */
class Services extends App {

/**
 * Landing page of the section (no content yet).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Serviços');
    }

}
