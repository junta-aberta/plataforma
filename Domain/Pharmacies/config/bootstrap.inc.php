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
use Domain\Pharmacies\Service\DutyPharmacies;
use Nata\Core\Configure;

    PublicMenu::add('services', 'pharmacies', 70, 'Farmácia de serviço', '/farmacias');
    Configure::write('Features.adminUrls.pharmacies', '/gestao/farmacias');
    Configure::write('Features.adminGroups.pharmacies', 'freguesia');

    Configure::write('Pharmacies', [
        // Days after today of the schedule shown on the public page.
        'upcomingDays' => 14,
    ]);

    HomeSections::register('pharmacies', 'pharmacies', 3, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $today = (new DutyPharmacies())->today();

        return $today === [] ? null : ['items' => $today];
    }, HomeSections::REGION_ASIDE);
