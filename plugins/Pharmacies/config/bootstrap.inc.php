<?php
/**
 * Pharmacies module (pharmacies on duty): bootstrap.
 *
 * The entry of the public menu and the path of the management area, how many
 * days of the schedule the public page shows, and the pharmacy on duty today
 * in the side column of the home page. No personal data: no privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeSections;
use App\Core\Navigation\PublicMenu;
use Pharmacies\Service\DutyPharmacies;
use Nata\Core\Configure;

    PublicMenu::add('services', 'pharmacies', 70, 'Farmácia de serviço', '/farmacias');
    Configure::write('Features.adminUrls.pharmacies', '/gestao/farmacias');
    Configure::write('Features.adminGroups.pharmacies', 'freguesia');

    Configure::write('Pharmacies', [
        // Days after today of the schedule shown on the public page.
        'upcomingDays' => 14,
        // The pharmacies' line (ANF, 24 hours a day): the duty pharmacy nearest
        // to the caller. Its cost, as the line publishes it, is shown next to
        // the number (Decreto-Lei n.º 59/2021).
        'helpLine' => [
            'number' => '1400',
            'cost' => 'chamada gratuita das 19h às 9h e aos sábados, domingos e feriados nacionais; das 9h às 19h, 0,10 € por minuto, de qualquer rede',
        ],
    ]);

    HomeSections::register('pharmacies', 'pharmacies', 3, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $today = (new DutyPharmacies())->today();

        return $today === [] ? null : ['items' => $today];
    }, HomeSections::REGION_ASIDE);
