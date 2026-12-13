<?php
/**
 * Newsletter module (newsletter e alertas): bootstrap.
 *
 * The settings, the entries in the public and management menus and on the
 * home page, the notifications, the scheduled job that makes and sends the
 * alerts and the weekly newsletter, the messages waiting for review, the
 * retention and the privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;
use App\Core\Notify\Notifications;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use App\Core\Scheduler\ScheduledJobs;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use Newsletter\Model\Table\NewsletterIssues;
use Newsletter\Service\Mailings;

    PublicMenu::add('news', 'newsletter', 90, 'Receber por email', '/subscrever');
    HomeLinks::register('newsletter', 'newsletter', 85, HomeLinks::page('Receber por email', 'Os alertas da freguesia logo que acontecem e uma newsletter por semana com o que vem aí.', '/subscrever'));
    Configure::write('Features.adminUrls.newsletter', '/gestao/newsletter');
    Configure::write('Features.adminGroups.newsletter', 'content');
    Configure::write('Features.adminShortcuts.newsletter', ['label' => 'Nova mensagem aos inscritos', 'url' => '/gestao/newsletter/nova']);

    Configure::write('Newsletter', [
        // Emails go only between these local hours (an alert of the night
        // goes in the morning).
        'sendHours' => [7, 22],
        // The weekly newsletter: the day (ISO, 5 = Friday) and the hour
        // (local) from which it goes; what comes in the next digestDays
        // days; at most digestItems per section.
        'digestWeekday' => 5,
        'digestHour' => 9,
        'digestDays' => 7,
        'digestItems' => 8,
        // IPMA's warnings that are alerts (the yellow ones are not).
        'alertLevels' => ['orange', 'red'],
        // Emails per run of the scheduled job (every 5 minutes).
        'batchSize' => 200,
        'unconfirmedDays' => 7,
        // The record of who got each issue, after which it is deleted.
        'deliveriesKeepDays' => 90,
        'limitPerIp' => ['count' => 10, 'seconds' => 3600],
    ]);

/**
 * Emails (App\Core\Notify) and the job that makes and sends them.
 */
    foreach (Mailings::NOTIFICATIONS as $newsletterNotification) {
        Notifications::register($newsletterNotification);
    }
    unset($newsletterNotification);

    ScheduledJobs::register('newsletter.run', 'newsletter', function (): ?string {
        $sent = (new Mailings())->run();

        return $sent === 0 ? null : sprintf('%d emails de alertas e newsletter enviados', $sent);
    });

    RetentionJobs::register('newsletter.unconfirmed', function (): int {
        $mailings = new Mailings();
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Newsletter.unconfirmedDays')), new DateTimeZone('UTC'));
        $deliveries = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Newsletter.deliveriesKeepDays')), new DateTimeZone('UTC'));

        return $mailings->purgeUnconfirmed($before) + $mailings->purgeDeliveries($deliveries);
    });

/**
 * The messages of the junta that a staff account sent for review.
 */
    Attention::register('newsletter.pending', 'newsletter', 27, function (): ?array {
        $query = TableRegistry::get('Newsletter.NewsletterIssues')->find()
            ->where(['NewsletterIssues.status' => NewsletterIssues::STATUS_PENDING])
            ->order(['NewsletterIssues.updated' => 'DESC', 'NewsletterIssues.id' => 'DESC']);
        $count = $query->count();
        if ($count === 0) {
            return null;
        }
        $items = [];
        foreach ((clone $query)->limit(3)->toArray() as $issue) {
            $items[] = ['title' => (string)$issue->subject, 'url' => '/gestao/newsletter/' . $issue->id];
        }

        return [
            'title' => $count === 1 ? '1 mensagem aos inscritos à espera de revisão' : sprintf('%d mensagens aos inscritos à espera de revisão', $count),
            'icon' => 'notice',
            'url' => '/gestao/newsletter',
            'link' => 'Ver as mensagens',
            'items' => $items,
        ];
    });

    PrivacyNotices::register('newsletter', 'newsletter', 67, fn (): array => [
        'title' => 'Alertas e newsletter por email',
        'data' => 'O endereço de email inscrito, o que escolheu receber (os alertas, a newsletter) e o que já lhe foi enviado.',
        'purpose' => 'Enviar os alertas da freguesia (avisos urgentes, cortes, avisos meteorológicos, encerramentos da junta), a newsletter semanal e as mensagens da junta aos inscritos.',
        'basis' => 'Consentimento (artigo 6.º, n.º 1, alínea a), do RGPD), que se retira com o link de cada email.',
        'retention' => sprintf('Uma inscrição não confirmada é apagada ao fim de %d dias; uma confirmada, quando é cancelada (com o registo do que recebeu). O registo de cada envio é apagado ao fim de %d dias. Os emails não têm imagens nem ligações de seguimento.', (int)Configure::read('Newsletter.unconfirmedDays'), (int)Configure::read('Newsletter.deliveriesKeepDays')),
    ]);
