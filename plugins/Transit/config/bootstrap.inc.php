<?php
/**
 * Transit module (next buses and trains): bootstrap.
 *
 * The networks offered (open GTFS feeds, with the attribution they ask for),
 * the limits of the import, the entries of the menus (the label says buses,
 * trains or both, from the freguesia's networks), the link in «Encontre
 * também» on the home page and the daily import (imports_run). No
 * personal data: no privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeLinks;
use App\Core\Imports\ImportJobs;
use App\Core\Navigation\PublicMenu;
use Nata\Core\Configure;
use Transit\Service\NextBuses;
use Transit\Service\TransitImport;

    PublicMenu::addProvider('services', 'transit', 75, fn (): array => [['label' => TransitImport::menuTitle(), 'url' => '/autocarros']]);
    Configure::write('Features.adminUrls.transit', '/gestao/autocarros');
    Configure::write('Features.adminGroups.transit', 'freguesia');

    Configure::write('Transit', [
        // key => label, the mode ('bus', the omission, or 'rail'), the
        // catalogue of the publisher (CKAN package_show: the newest ZIP is
        // used, as its address changes every year) or a fixed ZIP ('zip'), who
        // publishes and the licence. A network enters here only after its
        // licence was checked. 'accents' restores the accents the feed leaves
        // out (config/accents.php); 'routeNames' names the kinds of train
        // (route_short_name => name; 'Linha *' for the lines of the suburban
        // trains), shown with the number of the train.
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
            // Checked on 2026-12-10: the NAP of IMT lists the feed with «Sem
            // licença - Sem contrato» (no licence declared). The operator of
            // Junta Aberta decided to use it anyway, as public information of
            // a public operator shown to the public with its source; if CP
            // objects, the network comes out of this list.
            'cp' => [
                'label' => 'CP (comboios)',
                'mode' => 'rail',
                'zip' => 'https://publico.cp.pt/gtfs/gtfs.zip',
                'source' => 'CP - Comboios de Portugal',
                'sourceUrl' => 'https://nap-portugal.imt-ip.pt/nap/multimodalsupplydetail/176',
                'licence' => 'sem licença declarada',
                'licenceUrl' => 'https://nap-portugal.imt-ip.pt/nap/multimodalsupplydetail/176',
                'accents' => true,
                'routeNames' => ['AP' => 'Alfa Pendular', 'IC' => 'Intercidades', 'IR' => 'InterRegional', 'R' => 'Regional', 'U' => 'Urbano', 'Linha *' => 'Urbano'],
            ],
        ],
        // Days of departures kept from today (the import is daily).
        'days' => 3,
        // The page shows every departure left today, the first perStop of
        // each stop at once and the others behind «Ver todas» (the last of
        // the day always in sight); with none today, the next one. Up to
        // relativeMinutes away, the time is «dentro de N min».
        'perStop' => 5,
        'relativeMinutes' => 30,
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
 * «Encontre também» on the home page: the page of the next departures (there
 * is no room for them in the bar «agora»). The label says buses, trains or
 * both, from the freguesia's networks; none without a schedule ahead.
 */
    HomeLinks::register('transit', 'transit', 65, fn (): array => (new NextBuses())->stops() === [] ? [] : [['label' => TransitImport::title(), 'description' => 'As partidas que faltam hoje nas paragens e estações da freguesia.', 'url' => '/autocarros']]);

/**
 * The daily import of the networks' schedules; also right after a seed (the
 * demonstration, reset every night, would have no departures until the next
 * one).
 */
    ImportJobs::register('transit.gtfs', 'transit', fn (): ?string => TransitImport::run(), true);
