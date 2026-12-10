<?php
/**
 * Issues (reported problems) module: bootstrap.
 *
 * The categories, the limits of the reports, the access policy of the photos,
 * the type of the inbox (the follow-up of the confirmed issues) and the path of
 * the module's entry in the public menu.
 *
 * @license EUPL-1.2
 */

use App\Core\Auth\Roles;
use App\Core\Files\FilePolicy;
use App\Core\Home\HomeTasks;
use App\Core\Inbox\InboxStatistics;
use App\Core\Inbox\InboxTypes;
use App\Core\Inbox\Model\Table\InboxItems;
use App\Core\Indicators\PublicIndicators;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use Issues\Model\Table\IssuePhotos;
use Issues\Model\Table\Issues;
use Issues\Service\IssueReports;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('issues', 'issues', 10, 'Ocorrências', '/ocorrencias');
    HomeTasks::register('issues.report', 'issues', 20, 'Reportar uma ocorrência', 'Buraco na estrada, iluminação avariada, lixo por recolher.', '/ocorrencias/nova', 'pin');

    Configure::write('Issues', [
        // Stored value => label. The same for every junta (no per-junta lists).
        'categories' => [
            'roads' => 'Pavimento, passeios e buracos',
            'lighting' => 'Iluminação pública',
            'cleaning' => 'Limpeza e recolha de lixo',
            'green_spaces' => 'Jardins e espaços verdes',
            'signage' => 'Sinalização e trânsito',
            'urban_furniture' => 'Bancos, parques infantis e mobiliário urbano',
            'animals' => 'Animais abandonados ou perigosos',
            'other' => 'Outro',
        ],
        // Days an issue waits for the reporter's confirmation before it is
        // deleted (retention_purge, daily cron).
        'unconfirmedDays' => 7,
        // Business days to deal with an issue (deadline in the inbox).
        'responseDays' => 10,
        'maxPhotos' => 3,
        'maxPhotoBytes' => 8 * 1024 * 1024,
        // Reports per IP (a junta's own network shares one IP: generous).
        'limitPerIp' => ['count' => 10, 'seconds' => 3600],
    ]);

/**
 * The confirmed issues are followed up in the inbox (/gestao/pedidos), each
 * one on its page of the management area.
 */
    InboxTypes::register(Issues::INBOX_TYPE, 'Ocorrências', 'ocorrencias', 'issues', fn (int $id): string => '/gestao/ocorrencias/' . $id);

/**
 * The photos of an issue are seen only by the junta (any management role):
 * they may show people, cars and houses.
 */
    FilePolicy::register(IssuePhotos::FILE_CATEGORY, function ($file, $request): bool {
        $userId = FilePolicy::userId($request);

        return $userId !== null && array_intersect(Roles::MANAGEMENT, Roles::forUser($userId)) !== [];
    });

/**
 * Issues never confirmed are deleted after Issues.unconfirmedDays, with their
 * photos (retention_purge command, daily cron).
 */
    RetentionJobs::register('issues.unconfirmed', function (): int {
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Issues.unconfirmedDays')), new DateTimeZone('UTC'));

        return (new IssueReports())->purgeUnconfirmed($before);
    });

/**
 * Privacy policy: what a reported issue collects.
 */
    PrivacyNotices::register('issues', 'issues', 40, fn (): array => [
        'title' => 'Ocorrências reportadas',
        'data' => 'Nome e email de quem reporta, a descrição, o local (morada e, se o indicar, o ponto marcado no mapa ou a localização do telemóvel, que só é lida se o autorizar) e as fotografias, que podem mostrar pessoas, carros ou casas; as mensagens da junta e o histórico do tratamento (estado, quem o tratou e quando).',
        'purpose' => 'Resolver o problema reportado, informar quem o reportou e planear a manutenção do espaço público. As fotografias só são vistas pela junta.',
        'basis' => 'Exercício de funções de interesse público da junta (artigo 6.º, n.º 1, alínea e), do RGPD).',
        'retention' => sprintf('Uma ocorrência que não seja confirmada pelo link enviado por email é apagada ao fim de %d dias, com as fotografias. As confirmadas são guardadas enquanto forem precisas para o tratamento e pelo prazo de arquivo a que a junta está obrigada.', (int)Configure::read('Issues.unconfirmedDays')),
    ]);

/**
 * Public indicators: the confirmed issues of the period by category, and how
 * many were resolved (only counts).
 */
    PublicIndicators::register('issues.categories', 'issues', 20, function (DateTimeImmutable $from, DateTimeImmutable $to): ?array {
        $issues = TableRegistry::get('Issues.Issues')->find('confirmed')
            ->select(['Issues.id', 'Issues.category'])
            ->andWhere([
                'Issues.confirmed_at >=' => $from->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
                'Issues.confirmed_at <' => $to->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            ])
            ->hydrate(false)
            ->toArray();
        if ($issues === []) {
            return null;
        }
        $statuses = InboxStatistics::statuses(Issues::INBOX_TYPE, array_map(fn (array $issue): int => (int)$issue['id'], $issues));
        $counts = [];
        foreach ($issues as $issue) {
            $category = (string)$issue['category'];
            $counts[$category] ??= ['received' => 0, 'done' => 0];
            $counts[$category]['received']++;
            if (($statuses[(int)$issue['id']] ?? '') === InboxItems::DONE) {
                $counts[$category]['done']++;
            }
        }
        uasort($counts, fn (array $first, array $second): int => $second['received'] <=> $first['received']);
        $rows = [];
        foreach ($counts as $category => $count) {
            $rows[] = [(string)(Configure::read('Issues.categories.' . $category) ?? $category), $count['received'], $count['done']];
        }

        return ['title' => 'Ocorrências por categoria', 'columns' => ['Categoria', 'Reportadas', 'Resolvidas'], 'rows' => $rows];
    });
