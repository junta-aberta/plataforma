<?php
/**
 * Pharmacies module (pharmacies on duty): bootstrap.
 *
 * The entry of the public menu and the path of the management area, how many
 * days of the schedule the public page shows, and the pharmacy on duty today
 * in the bar «agora» of every page (App\Core\Home\NowBar). No personal data: no privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Content\PhoneNumbers;
use App\Core\Home\NowBar;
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

    // The bar «agora» of every page: the pharmacy on duty today (the first,
    // when several are), with its phone; nothing without a shift today.
    NowBar::register('pharmacies', 'pharmacies', 20, function (): ?array {
        $today = (new DutyPharmacies())->today();
        if ($today === []) {
            return null;
        }
        $pharmacy = $today[0]['pharmacy'];
        $phone = trim((string)$pharmacy->phone);

        return [
            'url' => '/farmacias',
            'icon' => 'pharmacy',
            'sr' => 'Farmácia de serviço: ',
            'text' => (string)$pharmacy->name,
            'tail' => $phone === '' ? null : $phone,
            'note' => $phone === '' ? null : PhoneNumbers::note($phone),
            'label' => 'Farmácia de serviço',
            'mobile' => 'more',
        ];
    });
