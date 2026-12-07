<?php
/**
 * Outages module (planned cuts of electricity, water and others): bootstrap.
 *
 * The entry of the public menu and the path of the management area, the
 * limits, the retention of the unconfirmed subscriptions, the outages in
 * "Próximos dias na freguesia" and, when one is about to start or under way,
 * in the alert band of the home page, and the privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeSections;
use App\Core\Home\UpcomingDays;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use Domain\Outages\Service\OutageNotices;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('news', 'outages', 60, 'Cortes de luz e água', '/cortes');
    Configure::write('Features.adminUrls.outages', '/gestao/cortes');
    Configure::write('Features.adminGroups.outages', 'services');

    Configure::write('Outages', [
        // Hours before its start from which an outage is in the alert band.
        'alertHours' => 48,
        // Days a subscription waits for its confirmation before it is
        // deleted (retention_purge command, daily cron).
        'unconfirmedDays' => 7,
        // Subscription requests per IP.
        'limitPerIp' => ['count' => 10, 'seconds' => 3600],
    ]);

    UpcomingDays::register('outages', 'outages', function (int $limit): array {
        $items = [];
        foreach (TableRegistry::get('Outages.Outages')->find('current')->limit($limit)->toArray() as $outage) {
            $items[] = ['starts_at' => $outage->starts_at, 'ends_at' => $outage->ends_at, 'title' => $outage->kindLabel(), 'url' => '/cortes', 'place' => mb_strimwidth((string)$outage->area, 0, 80, '…'), 'kind' => 'notice'];
        }

        return $items;
    });

    HomeSections::register('outages', 'outages', 30, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $soon = gmdate('Y-m-d H:i:s', time() + 3600 * (int)Configure::read('Outages.alertHours'));
        $items = TableRegistry::get('Outages.Outages')->find('current')->andWhere(['Outages.starts_at <=' => $soon])->toArray();

        return $items === [] ? null : ['items' => $items];
    }, HomeSections::REGION_ALERT);

/**
 * Subscriptions never confirmed are deleted after Outages.unconfirmedDays.
 */
    RetentionJobs::register('outages.unconfirmed', function (): int {
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Outages.unconfirmedDays')), new DateTimeZone('UTC'));

        return (new OutageNotices())->purgeUnconfirmed($before);
    });

/**
 * Privacy policy: the email subscriptions.
 */
    PrivacyNotices::register('outages', 'outages', 65, fn (): array => [
        'title' => 'Avisos de cortes por email',
        'data' => 'O endereço de email inscrito.',
        'purpose' => 'Enviar os avisos de cortes de luz, de água e outros na freguesia.',
        'basis' => 'Consentimento (artigo 6.º, n.º 1, alínea a), do RGPD), que se retira com o link de cada email.',
        'retention' => sprintf('Uma inscrição não confirmada é apagada ao fim de %d dias; uma confirmada, quando é cancelada.', (int)Configure::read('Outages.unconfirmedDays')),
    ]);
