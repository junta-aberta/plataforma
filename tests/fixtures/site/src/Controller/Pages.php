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
 * The site's own layout, by the name the site's repository gives it
 * (site_layout.tpl, from before NataPHP 2.0 took a plugin's layout.tpl).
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
