<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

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
 * Name, coat of arms, opening hours, contacts and the sections of the enabled
 * features (urgent notices, news, events), still empty.
 *
 * @return void
 */
    public function index(): void {}

}
