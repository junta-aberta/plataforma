<?php
/**
 * Requests module (contact, suggestions and complaints): bootstrap.
 *
 * The types of messages, the limits, the retention of the unconfirmed ones,
 * the type of the inbox (the follow-up of the confirmed messages) and the path
 * of the module's entry in the public menu.
 *
 * @license EUPL-1.2
 */

use App\Core\Inbox\InboxTypes;
use App\Core\Retention\RetentionJobs;
use Domain\Requests\Model\Table\ContactRequests;
use Domain\Requests\Service\ContactMessages;
use Nata\Core\Configure;

    Configure::write('Features.urls.requests', '/contacto');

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
        // Business days to answer a message (deadline in the inbox).
        'responseDays' => 10,
        // Messages per IP (a junta's own network shares one IP: generous).
        'limitPerIp' => ['count' => 10, 'seconds' => 3600],
    ]);

/**
 * The confirmed messages are followed up in the inbox (/gestao/pedidos), each
 * one on its page of the management area.
 */
    InboxTypes::register(ContactRequests::INBOX_TYPE, 'Contacto', 'contacto', 'requests', fn (int $id): string => '/gestao/contacto/' . $id);

/**
 * Messages never confirmed are deleted after Requests.unconfirmedDays.
 */
    RetentionJobs::register('requests.unconfirmed', function (): int {
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Requests.unconfirmedDays')), new DateTimeZone('UTC'));

        return (new ContactMessages())->purgeUnconfirmed($before);
    });
