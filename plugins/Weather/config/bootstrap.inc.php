<?php
/**
 * Weather module (forecast, IPMA warnings and fire danger): bootstrap.
 *
 * Where IPMA's open data is and how long it is kept, the entry of the public
 * menu and the item of the bar «agora» of every page (the temperature now at
 * the nearest station, and the warning in force now; the sky, the forecast of the next days, the fire
 * danger and every warning are on /tempo). No configuration per junta:
 * everything comes from the concelho of the tenant (tenants.concelho_code).
 * The feature's configuration may name
 * the place the data is from (`place_label`, shown as "Dados meteorológicos de
 * …"): a demonstration with a fictitious concelho uses the code of a real one.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\NowBar;
use App\Core\Navigation\PublicMenu;
use Weather\Service\LocalWeather;
use Nata\Core\Configure;

    Configure::write('Weather', [
        // IPMA's open data (dados abertos, with the attribution "Fonte: IPMA").
        'baseUrl' => 'https://api.ipma.pt/open-data',
        // Seconds to wait for IPMA; it never holds a page longer.
        'timeout' => 3,
        // Seconds the weather of a tenant is kept (IPMA updates the forecast
        // twice a day and the warnings when they change).
        'cacheSeconds' => 1800,
        // Seconds without asking IPMA again after a failure.
        'retryAfter' => 600,
        // The temperature now: the nearest station up to this far from the
        // freguesia, with a measurement of the last hours (the stations send
        // one an hour, with some delay).
        'stationMaxKm' => 30,
        'observationMaxHours' => 3,
    ]);

    PublicMenu::add('freguesia', 'weather', 65, 'Tempo e avisos', '/tempo');

    // The bar «agora» of every page: the temperature now, and the warning in
    // force now (LocalWeather::barItem()); nothing when IPMA fails.
    NowBar::register('weather', 'weather', 10, function (): ?array {
        $weather = (new LocalWeather())->forCurrentTenant();

        return $weather === null ? null : LocalWeather::barItem($weather);
    });
