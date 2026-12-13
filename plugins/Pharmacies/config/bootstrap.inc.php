<?php
/**
 * Pharmacies module (pharmacies on duty): bootstrap.
 *
 * The entry of the public menu and the path of the management area, how many
 * shifts the public page lists, the pharmacy on duty now in the bar «agora»
 * of every page (App\Core\Home\NowBar) and the warning of the dashboard when
 * the schedule is about to end. No personal data: no privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Home\NowBar;
use App\Core\Hours\OpeningHours;
use App\Core\Navigation\PublicMenu;
use Pharmacies\Service\DutyPharmacies;
use Nata\Core\Configure;

    PublicMenu::add('services', 'pharmacies', 70, 'Farmácia de serviço', '/farmacias');
    Configure::write('Features.adminUrls.pharmacies', '/gestao/farmacias');
    Configure::write('Features.adminGroups.pharmacies', 'freguesia');

    Configure::write('Pharmacies', [
        // Shifts listed in «Próximas semanas» (the one going on included).
        'upcomingShifts' => 3,
        // The dashboard warns when the last shift ends within these days.
        'endNoticeDays' => 14,
        // Largest CSV file of the schedule's import.
        'maxImportBytes' => 1024 * 1024,
        // A fixed moment for the pages (a date and time in the display
        // zone), only for the tests; null in every installation.
        'now' => null,
        // The pharmacies' line (ANF, 24 hours a day): the duty pharmacy nearest
        // to the caller. Its cost, as the line publishes it, is shown next to
        // the number (Decreto-Lei n.º 59/2021).
        'helpLine' => [
            'number' => '1400',
            'cost' => 'Chamada gratuita das 19h às 9h e aos sábados, domingos e feriados nacionais; das 9h às 19h, 0,10 € por minuto, de qualquer rede.',
        ],
        // The note above the help line, unless the feature's configuration
        // has its own (night_advice).
        'nightAdvice' => 'Antes de ir à noite, ligue para confirmar. A escala pode mudar.',
    ]);

    // The bar «agora» of every page: the pharmacy on duty now (the shift
    // whose window contains this moment; with several, the one of this
    // freguesia, then the nearest), by its short name, with its phone.
    NowBar::register('pharmacies', 'pharmacies', 20, function (): ?array {
        $current = (new DutyPharmacies())->current();
        if ($current === []) {
            return null;
        }
        $pharmacy = $current[0]['pharmacy'];
        $phone = trim((string)$pharmacy->phone);

        return [
            'url' => '/farmacias',
            'icon' => 'pharmacy',
            'sr' => 'Farmácia de serviço: ',
            'text' => $pharmacy->shortName(),
            'tail' => $phone === '' ? null : $phone,
            'shrink' => 'last',
            'label' => 'Farmácia de serviço',
            'mobile' => 'more',
        ];
    });

    // The dashboard: the schedule ends within Pharmacies.endNoticeDays (or
    // has ended), so the next one has to be imported.
    Attention::register('pharmacies.schedule', 'pharmacies', 60, function (): ?array {
        $now = DutyPharmacies::now();
        $end = (new DutyPharmacies($now))->endsSoon((int)Configure::read('Pharmacies.endNoticeDays'));
        if ($end === null) {
            return null;
        }
        $ended = $end <= $now;

        return [
            'title' => $ended ? 'A escala das farmácias terminou' : 'A escala das farmácias está a terminar',
            'icon' => 'calendar',
            'text' => ($ended ? 'O último turno terminou ' : 'O último turno termina ') . OpeningHours::momentWords($end, $now) . '. Importe a escala seguinte para o site continuar a mostrar a farmácia de serviço.',
            'url' => '/gestao/farmacias/importar',
            'link' => 'Importar a escala',
        ];
    });
