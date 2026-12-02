<?php
/**
 * Services module: bootstrap.
 *
 * The search in the catalog, the limits of the online requests, the
 * permission of the services with sensitive data, the type of the inbox (with
 * the checks needed before a request is done), the access policy of the
 * attached documents, the retention of the requests and the paths of the
 * module's entries in the public and management menus.
 *
 * @license EUPL-1.2
 */

use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Files\FilePolicy;
use App\Core\Inbox\InboxTypes;
use App\Core\Retention\RetentionJobs;
use App\Core\Search\SearchProviders;
use Domain\Services\Model\Table\ServiceDocuments;
use Domain\Services\Model\Table\ServiceRequestFiles;
use Domain\Services\Model\Table\ServiceRequests;
use Domain\Services\Service\OnlineRequests;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.urls.services', '/servicos');
    Configure::write('Features.adminUrls.services', '/gestao/servicos');
    Configure::write('Permissions.available.services/restricted', 'Tratar pedidos com dados sensíveis (atestados e outros serviços marcados como sensíveis)');

    Configure::write('Services', [
        'maxAttachments' => 3,
        'maxAttachmentBytes' => 10 * 1024 * 1024,
        // Requests per account and, without an account, per IP (a junta's own
        // network shares one IP: generous).
        'limitPerUser' => ['count' => 10, 'seconds' => 86400],
        'limitPerIp' => ['count' => 10, 'seconds' => 3600],
        // Days a request without an account waits for the email's
        // confirmation before it is deleted (retention_purge, daily cron).
        'unconfirmedDays' => 7,
    ]);

/**
 * Who may download the documents attached to a request and the documents
 * issued for it: the fregues of the request (account) and the junta (a
 * management role; for a service with sensitive data, only with the
 * 'services/restricted' permission).
 */
    $serviceFilePolicy = fn (string $table) => function ($file, $request) use ($table): bool {
        $userId = FilePolicy::userId($request);
        if ($userId === null) {
            return false;
        }
        $owner = TableRegistry::get('Services.' . $table)->find()->where([$table . '.file_id' => (int)$file->id])->first();
        $serviceRequest = $owner === null ? null : TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.id' => (int)$owner->service_request_id])->first();
        if ($serviceRequest === null) {
            return false;
        }
        if ((int)$serviceRequest->user_id === $userId) {
            return true;
        }
        if (array_intersect(Roles::MANAGEMENT, Roles::forUser($userId)) === []) {
            return false;
        }
        $service = TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$serviceRequest->service_id])->first();

        return $service !== null && (!$service->restricted || Permissions::has($userId, 'services', 'restricted'));
    };
    FilePolicy::register(ServiceRequestFiles::FILE_CATEGORY, $serviceFilePolicy('ServiceRequestFiles'));
    FilePolicy::register(ServiceDocuments::FILE_CATEGORY, $serviceFilePolicy('ServiceDocuments'));
    unset($serviceFilePolicy);

/**
 * The requests are followed up in the inbox (/gestao/pedidos), each one on its
 * page of the management area; a request is done only after the checks of its
 * service (identity in person, witnesses).
 */
    InboxTypes::register(ServiceRequests::INBOX_TYPE, 'Serviços', 'servicos', 'services', fn (int $id): string => '/gestao/servicos/pedidos/' . $id, fn ($item, string $status): ?string => OnlineRequests::refusal($item, $status));

/**
 * Requests never confirmed are deleted after Services.unconfirmedDays, with
 * their documents; the closed requests of a service with a retention
 * (services.retention_months) after it. Without one, nothing is deleted.
 */
    RetentionJobs::register('services.unconfirmed', function (): int {
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Services.unconfirmedDays')), new DateTimeZone('UTC'));

        return (new OnlineRequests())->purgeUnconfirmed($before);
    });
    RetentionJobs::register('services.retention', fn (): int => (new OnlineRequests())->purgeExpired());

/**
 * The search (/pesquisa) finds the published services.
 */
    SearchProviders::register('servicos', 'Serviços', 'services', function (array $words, int $limit): array {
        $results = [];
        $services = TableRegistry::get('Services.Services')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['Services.title', 'Services.summary', 'Services.description']))
            ->limit($limit)->toArray();
        foreach ($services as $service) {
            $results[] = ['title' => (string)$service->title, 'url' => '/servicos/' . $service->slug, 'excerpt' => (string)$service->summary, 'date' => null];
        }

        return $results;
    });
