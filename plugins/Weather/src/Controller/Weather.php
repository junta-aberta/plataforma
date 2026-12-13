<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Weather\Controller;

use App\Controller\App;
use App\Controller\WebApp;
use App\Core\Content\ActionLinks;
use App\Core\Features\Features;
use App\Core\Tenancy\TenantContext;
use Weather\Service\LocalWeather;
use Weather\Service\WeatherPage;

/**
 * Weather of the freguesia (/tempo): the weather warnings in force, the
 * temperature now and today, the next days and the rural fire danger of the
 * concelho, from IPMA (laid out by WeatherPage), with where to register a
 * burn (the platform of ICNF and, if the junta offers it, the request to the
 * junta: ActionLinks 'burn.request').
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
        $weather = (new LocalWeather())->forCurrentTenant();
        $burnRequest = ActionLinks::get('burn.request');
        $this->set([
            'weather' => $weather === null ? null : WeatherPage::build($weather, WebApp::shortName((string)TenantContext::current()->name), null, $burnRequest !== null),
            'burn_request' => $burnRequest,
            'place_label' => trim((string)(Features::config('weather')['place_label'] ?? '')),
        ]);
    }

}
