<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Transit\Controller;

use App\Controller\App;
use Transit\Service\NextBuses;
use Transit\Service\TransitImport;

/**
 * Next buses and trains (/autocarros): the departures left today at the
 * stops and stations the junta chose, from the published schedules of the
 * networks (not in real time), with the sources and the licences.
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
        $title = TransitImport::title();
        $this->_title($title);
        $buses = new NextBuses();
        $stops = $buses->stops();
        $this->set([
            'description' => $title . ' na freguesia, pelos horários publicados.',
            'page_title' => $title,
            'stops' => $stops,
            'has_buses' => in_array('bus', array_column($stops, 'mode'), true),
            'sources' => $buses->sources(),
        ]);
    }

}
