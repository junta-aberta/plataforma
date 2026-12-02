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
use App\Core\Inbox\InboxTypes;
use App\Core\Retention\RetentionJobs;
use Domain\Issues\Model\Table\IssuePhotos;
use Domain\Issues\Model\Table\Issues;
use Domain\Issues\Service\IssueReports;
use Nata\Core\Configure;

    Configure::write('Features.urls.issues', '/ocorrencias');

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
