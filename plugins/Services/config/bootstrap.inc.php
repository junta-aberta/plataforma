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

use App\Core\Account\AccountDocuments;
use App\Core\Account\AccountLinks;
use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Content\ActionLinks;
use App\Core\Files\FilePolicy;
use App\Core\Home\HomeTasks;
use App\Core\Inbox\InboxTypes;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use App\Core\Search\SearchProviders;
use Services\Model\Table\ServiceDocuments;
use Services\Model\Table\ServiceRequestFiles;
use Services\Model\Table\ServiceRequests;
use Services\Model\Table\Services;
use Services\Service\OnlineRequests;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('services', 'services', 10, 'Todos os serviços', '/servicos', true);
/**
 * The ready-made service of the burn registration (template 'burn'), once
 * the junta publishes it: linked from the fire danger of /tempo.
 */
    ActionLinks::register('burn.request', 'services', function (): ?array {
        $service = TableRegistry::get('Services.Services')->find('published')->andWhere(['Services.template' => 'burn'])->first();

        return $service === null ? null : ['label' => 'Pedir à junta para registar', 'url' => '/servicos/' . $service->slug];
    });

/**
 * The ready-made service of the dog licence (template 'dog_licence'), once
 * the junta publishes it: the link of the reminder before a licence expires.
 */
    ActionLinks::register('dog_licence.request', 'services', function (): ?array {
        $service = TableRegistry::get('Services.Services')->find('published')->andWhere(['Services.template' => 'dog_licence'])->first();

        return $service === null ? null : ['label' => 'Pedir a renovação', 'url' => '/servicos/' . $service->slug];
    });

    AccountLinks::register('services.requests', 'services', 10, 'Os meus pedidos', 'Os pedidos que fez à junta e o ponto em que estão.', '/servicos/pedidos');
    AccountLinks::register('services.documents', 'services', 20, 'Os meus documentos', 'Os atestados e as declarações que a junta emitiu para si, para descarregar.', '/balcao/documentos');
    // "Pedir um atestado": only when the junta has published services that issue documents.
    // Its text names the documents of the catalog ("Residência, composição do
    // agregado familiar, situação económica e mais 2."), never a fixed list.
    HomeTasks::register('services.documents', 'services', 10, 'Pedir um atestado', function (): string {
        $titles = array_map(fn ($service) => (string)$service->title, TableRegistry::get('Services.Services')->find('published')->andWhere(['Services.issues_document' => 1])->toArray());

        return Services::documentsSummary($titles);
    }, '/servicos?tipo=documentos', 'document', function (): bool {
        return TableRegistry::get('Services.Services')->find('published')->andWhere(['Services.issues_document' => 1])->count() > 0;
    });
    HomeTasks::register('services.catalog', 'services', 30, 'Serviços da junta', 'Todos os pedidos que a junta trata, com prazos e documentos.', '/servicos', 'grid');
    Configure::write('Features.adminUrls.services', '/gestao/servicos');
    Configure::write('Features.adminGroups.services', 'services');
    Configure::write('Features.adminNames.services', 'Catálogo de serviços');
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
 * "Os meus documentos" (Balcão digital): the documents issued for the requests
 * of an account (atestados, declarações), with their PDF.
 */
    AccountDocuments::register('services', 'services', function (int $userId): array {
        $requestIds = array_map('intval', array_column(TableRegistry::get('Services.ServiceRequests')->find()
            ->select(['ServiceRequests.id'])->where(['ServiceRequests.user_id' => $userId])->hydrate(false)->toArray(), 'id'));
        if ($requestIds === []) {
            return [];
        }
        $issued = TableRegistry::get('Services.ServiceDocuments')->find()
            ->where(['ServiceDocuments.service_request_id IN' => $requestIds, 'ServiceDocuments.file_id IS NOT' => null])
            ->toArray();
        if ($issued === []) {
            return [];
        }
        $uuids = [];
        foreach (TableRegistry::get('Files.Files')->find()->where(['Files.id IN' => array_map(fn ($document) => (int)$document->file_id, $issued)])->toArray() as $file) {
            $uuids[(int)$file->id] = (string)$file->uuid;
        }
        $documents = [];
        foreach ($issued as $document) {
            if (isset($uuids[(int)$document->file_id])) {
                $documents[] = ['title' => (string)$document->title, 'reference' => 'N.º ' . $document->reference(), 'issued_at' => $document->issued_at, 'url' => '/ficheiros/' . $uuids[(int)$document->file_id]];
            }
        }

        return $documents;
    });

/**
 * The requests are followed up in the inbox (/gestao/pedidos), each one on its
 * page of the management area; a request is done only after the checks of its
 * service (identity in person, witnesses).
 */
    InboxTypes::register(ServiceRequests::INBOX_TYPE, 'Serviços', 'servicos', 'services', fn (int $id): string => '/gestao/servicos/pedidos/' . $id, fn ($item, string $status): ?string => OnlineRequests::refusal($item, $status), fn ($item, string $previousStatus): int => OnlineRequests::publishOutcome($item, $previousStatus));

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
 * Privacy policy: what the requests of the services collect.
 */
    PrivacyNotices::register('services', 'services', 20, fn (): array => [
        'title' => 'Pedidos de serviços (atestados, declarações e outros)',
        'data' => 'Os dados que cada serviço pede no formulário (por exemplo, nome, morada, número de identificação fiscal, agregado familiar ou testemunhas), os documentos anexados, os documentos emitidos pela junta, o estado do pedido, as mensagens da junta e o histórico do tratamento (verificações ao balcão, quem o tratou e quando).',
        'purpose' => 'Tratar o pedido, emitir o documento pedido e permitir que quem o recebe confirme que é verdadeiro (código de verificação). Os pedidos com dados sensíveis só são vistos pelos trabalhadores com permissão para isso.',
        'basis' => 'Exercício de funções de interesse público e cumprimento de obrigações legais da junta (artigo 6.º, n.º 1, alíneas c) e e), do RGPD).',
        'retention' => sprintf('Um pedido sem conta que não seja confirmado pelo link enviado por email é apagado ao fim de %d dias, com os documentos. Os restantes são guardados pelo prazo de cada serviço, indicado na sua página, ou, sem prazo, pelo prazo de arquivo a que a junta está obrigada.', (int)Configure::read('Services.unconfirmedDays')),
    ]);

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
