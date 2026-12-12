<?php
/**
 * Requests module (contact: questions, suggestions, complaints and praise): bootstrap.
 *
 * The types of messages, the limits, the retention of the unconfirmed ones,
 * the type of the inbox (the follow-up of the confirmed messages) and the path
 * of the module's entry in the public menu.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeTasks;
use App\Core\Inbox\InboxTypes;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use Requests\Model\Table\ContactRequests;
use Requests\Service\ContactMessages;
use Nata\Core\Configure;

    PublicMenu::add('contact', 'requests', 10, 'Falar com a junta', '/contacto');
    HomeTasks::register('requests.contact', 'requests', 40, 'Contactar a junta', 'Perguntas, sugestões, reclamações e elogios, com resposta por email.', '/contacto', 'phone');

    Configure::write('Requests', [
        // Stored value => label, the same for every junta.
        'types' => [
            'question' => 'Pedido de informação',
            'suggestion' => 'Sugestão',
            'complaint' => 'Reclamação',
            'praise' => 'Elogio',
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

/**
 * Privacy policy: what the contact form collects.
 */
    PrivacyNotices::register('requests', 'requests', 30, fn (): array => [
        'title' => 'Mensagens de contacto',
        'data' => 'Nome, email, telefone (opcional) e o texto da mensagem; as mensagens da junta e o histórico do tratamento (estado, quem o tratou e quando).',
        'purpose' => 'Responder à pergunta, sugestão ou reclamação e acompanhar o seu tratamento.',
        'basis' => 'Exercício de funções de interesse público da junta (artigo 6.º, n.º 1, alínea e), do RGPD).',
        'retention' => sprintf('Uma mensagem que não seja confirmada pelo link enviado por email é apagada ao fim de %d dias. As confirmadas são guardadas enquanto forem precisas para o tratamento e pelo prazo de arquivo a que a junta está obrigada.', (int)Configure::read('Requests.unconfirmedDays')),
    ]);
