<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Transit\Controller;

use App\Controller\App;
use Transit\Service\NextBuses;

/**
 * Next buses (/autocarros): the departures of the next hours at the stops the
 * junta chose, from the published schedule of the network (not in real
 * time), with the source and the licence.
 */
class Transit extends App {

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
 * The page.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Próximos autocarros');
        $buses = new NextBuses();
        $this->set([
            'description' => 'Os próximos autocarros nas paragens da freguesia, pelos horários publicados.',
            'stops' => $buses->stops(),
            'source' => $buses->source(),
        ]);
    }

}
