<?php
/**
 * Pharmacies module (pharmacies on duty): bootstrap.
 *
 * The entry of the public menu and the path of the management area, how many
 * shifts the public page lists, the pharmacy on duty now in the bar «agora»
 * of every page (App\Core\Home\NowBar) and the warning of the dashboard when
 * the schedule is about to end («No site agora»). No personal data: no
 * privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\SiteNow;
use App\Core\Home\NowBar;
use App\Core\Hours\OpeningHours;
use App\Core\Navigation\PublicMenu;
use Pharmacies\Service\DutyPharmacies;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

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

/**
 * «No site agora» on the dashboard: until when the schedule goes (the end of
 * the last shift), with a warning when it ends within
 * Pharmacies.endNoticeDays days or has ended, so the next one is imported.
 */
    SiteNow::register('pharmacies', 'pharmacies', 30, function (): ?array {
        $url = '/gestao/farmacias';
        $end = TableRegistry::get('Pharmacies.PharmacyShifts')->lastEnd();
        if ($end === null) {
            return ['label' => 'Escala das farmácias', 'text' => 'Sem turnos', 'url' => '/gestao/farmacias/importar', 'warning' => 'importar a escala'];
        }
        $now = DutyPharmacies::now();
        if ($end <= $now) {
            return ['label' => 'Escala das farmácias', 'text' => 'Terminou ' . OpeningHours::momentWords($end, $now), 'url' => '/gestao/farmacias/importar', 'warning' => 'importar a escala seguinte'];
        }
        $warning = null;
        if ((new DutyPharmacies($now))->endsSoon((int)Configure::read('Pharmacies.endNoticeDays')) !== null) {
            $warning = 'está a terminar: importar a escala seguinte';
        }

        return ['label' => 'Escala das farmácias', 'text' => 'Até ' . OpeningHours::momentWords($end, $now), 'url' => $url, 'warning' => $warning];
    });
