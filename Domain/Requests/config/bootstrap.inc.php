<?php
/**
 * Requests module (contact, suggestions and complaints): bootstrap.
 *
 * The types of messages, the limits, the retention of the unconfirmed ones and
 * the paths of the module's entries in the public and management menus.
 *
 * @license EUPL-1.2
 */

use App\Core\Retention\RetentionJobs;
use Domain\Requests\Service\ContactMessages;
use Nata\Core\Configure;

    Configure::write('Features.urls.requests', '/contacto');
    Configure::write('Features.adminUrls.requests', '/gestao/pedidos');

    Configure::write('Requests', [
        // Stored value => label, the same for every junta.
        'types' => [
            'question' => 'Pedido de informação',
            'suggestion' => 'Sugestão',
            'complaint' => 'Reclamação',
        ],
        // Days a message waits for the sender's confirmation before it is
        // deleted (retention_purge command, daily cron).
        'unconfirmedDays' => 7,
        // Messages per IP (a junta's own network shares one IP: generous).
        'limitPerIp' => ['count' => 10, 'seconds' => 3600],
    ]);

/**
 * Messages never confirmed are deleted after Requests.unconfirmedDays.
 */
    RetentionJobs::register('requests.unconfirmed', function (): int {
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Requests.unconfirmedDays')), new DateTimeZone('UTC'));

        return (new ContactMessages())->purgeUnconfirmed($before);
    });
