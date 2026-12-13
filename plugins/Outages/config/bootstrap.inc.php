<?php
/**
 * Outages module (planned cuts of electricity, water and others): bootstrap.
 *
 * The entry of the public menu and the path of the management area, the
 * limits, the retention of the unconfirmed subscriptions, the outages in
 * "Próximos dias na freguesia" and, when one is about to start or under way,
 * in the notices of the next days on the home page, the imported outages
 * waiting for approval in "Precisa da sua atenção", and the privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Home\NoticeStrip;
use App\Core\Home\UpcomingDays;
use App\Core\Imports\ImportJobs;
use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use App\View\Helper\Content;
use Outages\Service\EredesImport;
use Outages\Service\OutageNotices;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('news', 'outages', 60, 'Cortes de luz e água', '/cortes');

    // «Encontre também» on the home page.
    HomeLinks::register('outages', 'outages', 50, HomeLinks::page('Cortes de luz e água', 'Os cortes programados na freguesia e os avisos por email.', '/cortes'));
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
        // Open data of E-REDES (Service\EredesClient, import 'outages.eredes'):
        // the planned interruptions, one record per postcode.
        'eredes' => [
            'baseUrl' => 'https://e-redes.opendatasoft.com/api/explore/v2.1/catalog/datasets/network-scheduling-work',
            'timeout' => 20,
            'pageSize' => 100,
            // Records read per concelho, at most (a few hundred in the whole country).
            'maxRecords' => 2000,
        ],
    ]);

    UpcomingDays::register('outages', 'outages', function (int $limit): array {
        $items = [];
        foreach (TableRegistry::get('Outages.Outages')->find('current')->limit($limit)->toArray() as $outage) {
            $items[] = ['starts_at' => $outage->starts_at, 'ends_at' => $outage->ends_at, 'title' => $outage->kindLabel(), 'url' => '/cortes#corte-' . $outage->id, 'place' => mb_strimwidth((string)$outage->area, 0, 80, '…'), 'kind' => 'notice'];
        }

        return $items;
    });

    // The outages under way or starting in the next alertHours, in the notices
    // of the next days at the top of the home page: the kind, when and where.
    NoticeStrip::register('outages', 'outages', function (): array {
        $soon = gmdate('Y-m-d H:i:s', time() + 3600 * (int)Configure::read('Outages.alertHours'));
        $items = [];
        foreach (TableRegistry::get('Outages.Outages')->find('current')->andWhere(['Outages.starts_at <=' => $soon])->toArray() as $outage) {
            $items[] = ['kind' => $outage->kindLabel(), 'tone' => 'urgent', 'title' => mb_strimwidth(trim(preg_replace('/\s+/u', ' ', (string)$outage->area)), 0, 140, '…'), 'url' => '/cortes#corte-' . $outage->id, 'starts_at' => $outage->starts_at, 'ends_at' => $outage->ends_at];
        }

        return $items;
    });

/**
 * "Precisa da sua atenção": the outages imported from E-REDES waiting for the
 * junta's approval (any management account approves: «Aprovar» is the main
 * action).
 */
    Attention::register('outages.pending', 'outages', 15, function (int $userId): array {
        $query = TableRegistry::get('Outages.Outages')->find()
            ->where(['Outages.review' => 'pending'])
            ->order(['Outages.starts_at' => 'ASC']);
        $rows = [];
        foreach ((clone $query)->limit(3)->toArray() as $outage) {
            $url = '/gestao/cortes/' . $outage->id . '/editar';
            $title = Content::formatPeriod($outage->starts_at, $outage->ends_at);
            $rows[] = Attention::row('review', 'power', 'Corte por aprovar · ' . $outage->operator, $title, $url, 'Chegou ' . Attention::age($outage->created), 'Só aparece no site depois de aprovado', [
                ['label' => 'Aprovar', 'url' => '/gestao/cortes/' . $outage->id . '/aprovar', 'primary' => true, 'post' => true, 'sr' => ' o corte de ' . $title],
                ['label' => 'Ver', 'url' => $url, 'sr' => ' o corte de ' . $title],
            ]);
        }
        $count = $query->count();
        if ($count > 3) {
            $rows[] = Attention::more('review', $count - 3, sprintf('e mais %d %s', $count - 3, $count - 3 === 1 ? 'corte por aprovar' : 'cortes por aprovar'), '/gestao/cortes?estado=por-aprovar');
        }

        return $rows;
    });

/**
 * The planned interruptions of E-REDES, waiting for the junta's approval
 * (imports_run command, daily cron), in the freguesias whose concelho and
 * freguesia are set (/gestao/cortes/e-redes).
 */
    ImportJobs::register('outages.eredes', 'outages', function (): ?string {
        $counts = (new EredesImport())->run();

        return $counts === null ? null : sprintf('%d novos por aprovar, %d atualizados, %d retirados', $counts['created'], $counts['updated'], $counts['removed']);
    });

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
