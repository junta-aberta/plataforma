<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Site\Controller;

use Nata\Controller\Controller;

/**
 * Pages of the test site (tests of the site area).
 */
class Pages extends Controller {

/**
 * The site's own layout (CONTORNO-NATAPHP-10): the view looks in the app's
 * folders first, so a plugin's layout.tpl loses to the platform's.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->viewBuilder()->layout('site_layout');

        return parent::beforeFilter();
    }

/**
 * Home page.
 *
 * @return void
 */
    public function home(): void {
        $this->set('page', 'home');
    }

/**
 * Second page.
 *
 * @return void
 */
    public function about(): void {
        $this->set('page', 'about');
    }

}
