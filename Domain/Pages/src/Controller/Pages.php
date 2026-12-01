<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pages\Controller;

use App\Controller\App;

/**
 * Pages: public pages.
 */
class Pages extends App {

/**
 * Landing page of the section (no content yet).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Páginas');
    }

}
