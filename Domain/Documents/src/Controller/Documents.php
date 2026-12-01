<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Documents\Controller;

use App\Controller\App;

/**
 * Documents: public pages.
 */
class Documents extends App {

/**
 * Landing page of the section (no content yet).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Documentos');
    }

}
