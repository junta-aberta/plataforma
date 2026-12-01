<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Controller;

use App\Controller\App;

/**
 * News: public pages.
 */
class News extends App {

/**
 * Landing page of the section (no content yet).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Notícias');
    }

}
