<?php
/**
 * Transit module (next buses): bootstrap.
 *
 * The networks offered (only open GTFS feeds whose licence allows this use,
 * with the attribution they ask for), the limits of the import, the entries of
 * the menus, the next buses in the side column of the home page and the daily
 * import (imports_run). No personal data: no privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeSections;
use App\Core\Imports\ImportJobs;
use App\Core\Navigation\PublicMenu;
use Nata\Core\Configure;
use Transit\Service\NextBuses;
use Transit\Service\TransitImport;

    PublicMenu::add('services', 'transit', 75, 'Próximos autocarros', '/autocarros');
    Configure::write('Features.adminUrls.transit', '/gestao/autocarros');
    Configure::write('Features.adminGroups.transit', 'freguesia');

    Configure::write('Transit', [
        // key => label, the catalogue of the publisher (CKAN package_show: the
        // newest ZIP is used, as its address changes every year) or a fixed
        // ZIP ('zip'), who publishes and the licence. A network enters here
        // only after its licence was checked.
        'networks' => [
            // Licence checked on 2026-12-10: CC BY 4.0 (catalogue and NAP of IMT).
            'guimaraes' => [
                'label' => 'Guimabus (Guimarães)',
                'package' => 'https://minhoaccesspoint.eu/api/3/action/package_show?id=operador-de-sptp-de-guimaraes',
                'source' => 'Município de Guimarães / Pentágono Urbano',
                'sourceUrl' => 'https://minhoaccesspoint.eu/dataset/operador-de-sptp-de-guimaraes',
                'licence' => 'CC BY 4.0',
                'licenceUrl' => 'https://creativecommons.org/licenses/by/4.0/deed.pt',
            ],
            // Licence checked on 2026-12-10: CC BY 4.0 (catalogue and NAP of IMT).
            'barcelos' => [
                'label' => 'TUBA (Barcelos)',
                'package' => 'https://minhoaccesspoint.eu/api/3/action/package_show?id=paragem-de-passageiros-de-barcelos',
                'source' => 'Município de Barcelos / Pentágono Urbano',
                'sourceUrl' => 'https://minhoaccesspoint.eu/dataset/paragem-de-passageiros-de-barcelos',
                'licence' => 'CC BY 4.0',
                'licenceUrl' => 'https://creativecommons.org/licenses/by/4.0/deed.pt',
            ],
            // Licence checked on 2026-12-10: CC BY 4.0 (catalogue and NAP of IMT).
            'famalicao' => [
                'label' => 'MobiAve (Vila Nova de Famalicão)',
                'package' => 'https://minhoaccesspoint.eu/api/3/action/package_show?id=veiculo-de-transporte-de-passageiros-de-vila-nova-de-famalicao',
                'source' => 'Município de Vila Nova de Famalicão / Pentágono Urbano',
                'sourceUrl' => 'https://minhoaccesspoint.eu/dataset/veiculo-de-transporte-de-passageiros-de-vila-nova-de-famalicao',
                'licence' => 'CC BY 4.0',
                'licenceUrl' => 'https://creativecommons.org/licenses/by/4.0/deed.pt',
            ],
        ],
        // Days of departures kept from today (the import is daily).
        'days' => 3,
        // The page shows the departures of the next hours, at most perStop
        // per stop (or the next one, later).
        'windowHours' => 3,
        'perStop' => 4,
        // Stops a freguesia can choose.
        'maxStops' => 10,
        // The downloaded feed is shared by the freguesias for these hours.
        'cacheHours' => 20,
        // Seconds of a download, and the biggest download and file of the ZIP.
        'timeout' => 60,
        'maxDownloadBytes' => 100 * 1024 * 1024,
        'maxEntryBytes' => 300 * 1024 * 1024,
        // Local files (file://) as sources: only in the tests.
        'allowFileUrls' => false,
    ]);

/**
 * Home page: the next buses of the chosen stops, in the side column; hidden
 * without a schedule ahead.
 */
    HomeSections::register('transit', 'transit', 4, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $next = (new NextBuses())->next(4);

        return $next === [] ? null : ['departures' => $next];
    }, HomeSections::REGION_ASIDE);

/**
 * The daily import of the network's schedule; also right after a seed (the
 * demonstration, reset every night, would have no buses until the next one).
 */
    ImportJobs::register('transit.gtfs', 'transit', fn (): ?string => TransitImport::run(), true);
