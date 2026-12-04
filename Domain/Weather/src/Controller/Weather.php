<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Weather\Controller;

use App\Controller\App;
use App\Core\Features\Features;
use Domain\Weather\Service\LocalWeather;

/**
 * Weather of the freguesia (/tempo): the forecast, the weather warnings in
 * force and the rural fire danger of the concelho, from IPMA.
 */
class Weather extends App {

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
 * The weather page.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Tempo e avisos');
        $this->set([
            'weather' => (new LocalWeather())->forCurrentTenant(),
            'place_label' => trim((string)(Features::config('weather')['place_label'] ?? '')),
        ]);
    }

}
