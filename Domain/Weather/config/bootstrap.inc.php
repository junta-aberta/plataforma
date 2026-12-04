<?php
/**
 * Weather module (forecast, IPMA warnings and fire danger): bootstrap.
 *
 * Where IPMA's open data is and how long it is kept, the entry of the public
 * menu and the two sections of the home page: the orange and red warnings in
 * the alert band, and the weather of the next days with the fire danger in the
 * side column. No configuration per junta: everything comes from the concelho
 * of the tenant (tenants.concelho_code). The feature's configuration may name
 * the place the data is from (`place_label`, shown as "Dados meteorológicos de
 * …"): a demonstration with a fictitious concelho uses the code of a real one.
 *
 * @license EUPL-1.2
 */

use App\Core\Features\Features;
use App\Core\Home\HomeSections;
use App\Core\Navigation\PublicMenu;
use Domain\Weather\Service\LocalWeather;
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
    ]);

    PublicMenu::add('news', 'weather', 50, 'Tempo e avisos', '/tempo');

    HomeSections::register('weather.alerts', 'weather', 20, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'alerts.tpl', function () {
        $weather = (new LocalWeather())->forCurrentTenant();

        return $weather === null || $weather['alerts'] === [] ? null : ['alerts' => $weather['alerts'], 'place' => $weather['place']];
    }, HomeSections::REGION_ALERT);

    HomeSections::register('weather', 'weather', 5, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $weather = (new LocalWeather())->forCurrentTenant();

        return $weather === null ? null : ['weather' => $weather, 'days' => array_slice($weather['forecast'], 0, 3), 'place_label' => trim((string)(Features::config('weather')['place_label'] ?? ''))];
    }, HomeSections::REGION_ASIDE);
