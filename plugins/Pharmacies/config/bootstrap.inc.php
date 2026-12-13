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

use App\Core\Admin\SiteNow;
use App\Core\Calendar\BusinessDays;
use App\Core\Home\NowBar;
use App\Core\Navigation\PublicMenu;
use App\View\Helper\Content;
use Pharmacies\Service\DutyPharmacies;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('services', 'pharmacies', 70, 'Farmácia de serviço', '/farmacias');
    Configure::write('Features.adminUrls.pharmacies', '/gestao/farmacias');
    Configure::write('Features.adminGroups.pharmacies', 'freguesia');

    Configure::write('Pharmacies', [
        // Days after today of the schedule shown on the public page.
        'upcomingDays' => 14,
        // The dashboard warns when the rota written by the junta ends in less
        // than this many days («No site agora»).
        'rotaNoticeDays' => 14,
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
            'shrink' => 'last',
            'label' => 'Farmácia de serviço',
            'mobile' => 'more',
        ];
    });

/**
 * «No site agora» on the dashboard: until when the rota written by the junta
 * goes, with a warning when it ends in less than Pharmacies.rotaNoticeDays
 * days (or already ended).
 */
    SiteNow::register('pharmacies', 'pharmacies', 30, function (): ?array {
        $today = BusinessDays::today();
        $last = TableRegistry::get('Pharmacies.PharmacyShifts')->find()
            ->order(['PharmacyShifts.ends_on' => 'DESC'])
            ->first();
        $url = '/gestao/farmacias';
        if ($last === null) {
            return ['label' => 'Escala das farmácias', 'text' => 'Sem turnos', 'url' => $url, 'warning' => 'acrescentar a escala'];
        }
        $end = substr((string)($last->ends_on instanceof DateTimeInterface ? $last->ends_on->format('Y-m-d') : $last->ends_on), 0, 10);
        $days = (int)(new DateTimeImmutable($today))->diff(new DateTimeImmutable($end))->format('%r%a');
        if ($days < 0) {
            return ['label' => 'Escala das farmácias', 'text' => 'Terminou a ' . Content::format($end, 'dayMonth'), 'url' => $url, 'warning' => 'acrescentar os turnos seguintes'];
        }
        $warning = null;
        if ($days < (int)Configure::read('Pharmacies.rotaNoticeDays')) {
            $warning = $days === 0 ? 'termina hoje: acrescentar os turnos seguintes' : sprintf('faltam %d %s: acrescentar os turnos seguintes', $days, $days === 1 ? 'dia' : 'dias');
        }

        return ['label' => 'Escala das farmácias', 'text' => 'Até ' . Content::format($end, 'dayMonth'), 'url' => $url, 'warning' => $warning];
    });
