<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Home\HomeSections;

/**
 * Public home page of the tenant.
 */
class Home extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index']);

        return $result;
    }

/**
 * Name, coat of arms, opening hours, contacts and the sections the modules of
 * the enabled features register (HomeSections): urgent notices, news, events...
 *
 * @return void
 */
    public function index(): void {
        $this->set('home_sections', HomeSections::forCurrentTenant());
    }

}
