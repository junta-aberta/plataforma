<?php
/**
 * Services module: bootstrap.
 *
 * The search in the catalog, the limits of the online requests, the
 * permission of the services with sensitive data, the access policy of the
 * attached documents, the retention of the requests never confirmed and the
 * paths of the module's entries in the public and management menus.
 *
 * @license EUPL-1.2
 */

use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Files\FilePolicy;
use App\Core\Retention\RetentionJobs;
use App\Core\Search\SearchProviders;
use Domain\Services\Model\Table\ServiceRequestFiles;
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
 * Who may download the documents attached to a request: the fregues of the
 * request (account) and the junta (a management role; for a service with
 * sensitive data, only with the 'services/restricted' permission).
 */
    FilePolicy::register(ServiceRequestFiles::FILE_CATEGORY, function ($file, $request): bool {
        $userId = FilePolicy::userId($request);
        if ($userId === null) {
            return false;
        }
        $attachment = TableRegistry::get('Services.ServiceRequestFiles')->find()->where(['ServiceRequestFiles.file_id' => (int)$file->id])->first();
        $serviceRequest = $attachment === null ? null : TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.id' => (int)$attachment->service_request_id])->first();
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
    });

/**
 * Requests never confirmed are deleted after Services.unconfirmedDays, with
 * their documents.
 */
    RetentionJobs::register('services.unconfirmed', function (): int {
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Services.unconfirmedDays')), new DateTimeZone('UTC'));

        return (new OnlineRequests())->purgeUnconfirmed($before);
    });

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
