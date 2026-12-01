<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Issues\Controller;

use App\Controller\App;

/**
 * Issues (reported problems): public pages.
 */
class Issues extends App {

/**
 * Landing page of the section (no content yet).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Ocorrências');
    }

}
