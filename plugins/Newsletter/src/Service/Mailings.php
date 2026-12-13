<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Newsletter\Service;

use App\Core\Auth\Email;
use App\Core\Content\RecentContent;
use App\Core\Home\NoticeStrip;
use App\Core\Home\NowBar;
use App\Core\Home\UpcomingDays;
use App\Core\Mail\TenantMail;
use App\Core\Notify\Notifications;
use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Newsletter\Model\Table\NewsletterIssues;
use Newsletter\Model\Table\NewsletterSubscribers;

/**
 * The alerts and the newsletter of the freguesia, by email, through
 * App\Core\Notify.
 *
 * A resident subscribes an email and switches on the alerts, the newsletter
 * or both (confirmed through the emailed link, which also changes or cancels
 * them). What is sent is an issue (newsletter_issues), sent once to each
 * subscriber of its list confirmed before it was queued
 * (newsletter_deliveries):
 *
 * - the alerts, made by the scheduled job from what the core already knows,
 *   without knowing the modules: the notices of the next days
 *   (App\Core\Home\NoticeStrip: the urgent notices, the outages, the
 *   closures and other hours of the junta) and the warning of IPMA in the
 *   bar «agora» (App\Core\Home\NowBar), only `Newsletter.alertLevels`; each
 *   one once (`source_key`);
 * - the weekly newsletter, on `Newsletter.digestWeekday` from
 *   `Newsletter.digestHour`: what comes in the next days
 *   (App\Core\Home\UpcomingDays) and what was published since the last one
 *   (App\Core\Content\RecentContent); only when there is something;
 * - the messages of the junta, written in the management area.
 *
 * Everything goes only between `Newsletter.sendHours` (local time), in
 * batches of `Newsletter.batchSize` per run.
 */
class Mailings {

    public const CONFIRM = 'newsletter.confirm';
    public const MANAGE = 'newsletter.manage';
    public const ISSUE = 'newsletter.issue';

/**
 * Every notification of the module (registered in its bootstrap).
 *
 * @var array<int, string>
 */
    public const NOTIFICATIONS = [self::CONFIRM, self::MANAGE, self::ISSUE];

/**
 * Tokens of the links given in this run: subscriber id => token (one link
 * per subscriber and run, so the emails of one run all work).
 *
 * @var array<int, string>
 */
    private array $_tokens = [];

/**
 * Subscribes an email to some lists and sends the confirmation link. An
 * email not confirmed yet gets the new choice and a new link; a confirmed one
 * keeps its choice and gets a link to manage it. The answer to the visitor is
 * always the same.
 *
 * @param string $email Email.
 * @param array<int, string> $lists Lists (NewsletterSubscribers::LISTS keys).
 * @return void
 */
    public function subscribe(string $email, array $lists): void {
        $table = TableRegistry::get('Newsletter.NewsletterSubscribers');
        $email = Email::normalize($email);
        $choice = self::_choice($lists);
        $token = self::newToken();
        $subscriber = $table->find()->where(['NewsletterSubscribers.email' => $email])->first();
        if ($subscriber === null) {
            $subscriber = $table->save(['email' => $email, 'token_hash' => hash('sha256', $token), 'confirmed_at' => null] + $choice);
        } elseif ($subscriber->confirmed_at === null) {
            $table->updateAll(['token_hash' => hash('sha256', $token)] + $choice, ['id' => (int)$subscriber->id]);
            $subscriber = $table->get((int)$subscriber->id);
        } else {
            $table->updateAll(['token_hash' => hash('sha256', $token)], ['id' => (int)$subscriber->id]);
        }
        $confirmed = $subscriber->confirmed_at !== null;
        Notifications::send($confirmed ? self::MANAGE : self::CONFIRM, $subscriber, [
            'lists' => $subscriber->listsSentence(),
            'button' => ['label' => $confirmed ? 'Gerir a inscrição' : 'Confirmar', 'url' => self::subscriberUrl($token)],
        ]);
    }

/**
 * Confirms a subscription.
 *
 * @param \Nata\ORM\Entity $subscriber Subscriber.
 * @return void
 */
    public function confirm(Entity $subscriber): void {
        if ($subscriber->confirmed_at === null) {
            TableRegistry::get('Newsletter.NewsletterSubscribers')->updateAll(['confirmed_at' => gmdate('Y-m-d H:i:s')], ['id' => (int)$subscriber->id]);
        }
    }

/**
 * Changes the lists of a subscriber; with none left, the subscription is
 * deleted (nothing is kept of who receives nothing).
 *
 * @param \Nata\ORM\Entity $subscriber Subscriber.
 * @param array<int, string> $lists Lists to receive.
 * @return bool Whether the subscription still exists.
 */
    public function changeLists(Entity $subscriber, array $lists): bool {
        $choice = self::_choice($lists);
        if (array_sum($choice) === 0) {
            $this->unsubscribe($subscriber);

            return false;
        }
        TableRegistry::get('Newsletter.NewsletterSubscribers')->updateAll($choice, ['id' => (int)$subscriber->id]);

        return true;
    }

/**
 * Deletes a subscription, with the record of what it got.
 *
 * @param \Nata\ORM\Entity $subscriber Subscriber.
 * @return void
 */
    public function unsubscribe(Entity $subscriber): void {
        TableRegistry::get('Newsletter.NewsletterDeliveries')->deleteAll(['subscriber_id' => (int)$subscriber->id]);
        TableRegistry::get('Newsletter.NewsletterSubscribers')->deleteAll(['id' => (int)$subscriber->id]);
    }

/**
 * Deletes the subscriptions never confirmed and created before $before.
 *
 * @param \DateTimeInterface $before Limit (UTC).
 * @return int Subscriptions deleted.
 */
    public function purgeUnconfirmed(DateTimeInterface $before): int {
        return (int)TableRegistry::get('Newsletter.NewsletterSubscribers')->deleteAll([
            'confirmed_at IS' => null,
            'created <' => $before->format('Y-m-d H:i:s'),
        ]);
    }

/**
 * Deletes the record of the deliveries before $before (who got an issue is
 * only needed while it is being sent).
 *
 * @param \DateTimeInterface $before Limit (UTC).
 * @return int Rows deleted.
 */
    public function purgeDeliveries(DateTimeInterface $before): int {
        return (int)TableRegistry::get('Newsletter.NewsletterDeliveries')->deleteAll(['sent_at <' => $before->format('Y-m-d H:i:s')]);
    }

/**
 * What the scheduled job does: makes the new alerts and, on its day, the
 * weekly newsletter, and sends a batch of what is queued. Nothing outside
 * `Newsletter.sendHours` (local time).
 *
 * @param \DateTimeInterface|null $now Now (tests).
 * @return int Emails sent.
 */
    public function run(?DateTimeInterface $now = null): int {
        $now = DateTimeImmutable::createFromInterface($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('UTC'));
        $local = $now->setTimezone(self::zone());
        [$fromHour, $toHour] = (array)Configure::read('Newsletter.sendHours');
        $hour = (int)$local->format('G');
        if ($hour < (int)$fromHour || $hour >= (int)$toHour) {
            return 0;
        }
        $this->_tokens = [];
        $this->collectAlerts($now);
        $this->collectDigest($now);

        return $this->sendQueued($now);
    }

/**
 * Queues an alert for each notice of the next days and for the warning of
 * IPMA that has none yet.
 *
 * @param \DateTimeImmutable $now Now (UTC).
 * @return int Alerts queued.
 */
    public function collectAlerts(DateTimeImmutable $now): int {
        $queued = 0;
        foreach (NoticeStrip::forCurrentTenant($now) as $notice) {
            $key = 'strip:' . sha1($notice['kind'] . '|' . $notice['url'] . '|' . $notice['start'] . '|' . $notice['title']);
            $url = str_starts_with($notice['url'], '#') ? '/' . $notice['url'] : $notice['url'];
            $queued += (int)$this->_queueAlert($key, sprintf('%s: %s', $notice['kind'], $notice['title']), [$notice['when'] . '.', $notice['title']], $url, $now);
        }
        $bar = NowBar::forCurrentTenant();
        $warning = $bar['alert'] ?? null;
        if ($warning !== null && in_array((string)$warning['level'], (array)Configure::read('Newsletter.alertLevels'), true)) {
            $day = $now->setTimezone(self::zone())->format('Y-m-d');
            $key = 'weather:' . sha1($warning['level'] . '|' . $warning['label'] . '|' . $day);
            $text = trim(sprintf('%s, %s.', $warning['label'], (string)($warning['until'] ?? '')), ', .') . '.';
            $queued += (int)$this->_queueAlert($key, (string)$warning['label'], [$text, 'Aviso do IPMA para o concelho. Siga as recomendações da Proteção Civil.'], (string)($warning['url'] ?? '/tempo'), $now);
        }

        return $queued;
    }

/**
 * On its day and from its hour, queues the weekly newsletter, once a week,
 * when there is something to tell: what comes in the next days and what was
 * published since the last one.
 *
 * @param \DateTimeImmutable $now Now (UTC).
 * @return bool Whether it was queued now.
 */
    public function collectDigest(DateTimeImmutable $now): bool {
        $local = $now->setTimezone(self::zone());
        if ((int)$local->format('N') !== (int)Configure::read('Newsletter.digestWeekday') || (int)$local->format('G') < (int)Configure::read('Newsletter.digestHour')) {
            return false;
        }
        $key = 'digest:' . $local->format('o-\WW');
        $issues = TableRegistry::get('Newsletter.NewsletterIssues');
        if ($issues->find()->where(['NewsletterIssues.source_key' => $key])->count() > 0) {
            return false;
        }
        $last = $issues->find()->where(['NewsletterIssues.kind' => 'digest'])->order(['NewsletterIssues.queued_at' => 'DESC'])->first();
        $since = $last !== null && $last->queued_at !== null
            ? DateTimeImmutable::createFromInterface($last->queued_at instanceof DateTimeInterface ? $last->queued_at : new DateTimeImmutable((string)$last->queued_at, new DateTimeZone('UTC')))
            : $now->modify('-7 days');
        $body = $this->digestBody($now, $since);
        if ($body === null) {
            return false;
        }
        $issues->save([
            'list' => 'newsletter',
            'kind' => 'digest',
            'source_key' => $key,
            'subject' => sprintf('Esta semana na freguesia: %s', Content::format($local, 'date')),
            'body' => $body,
            'url' => '/',
            'status' => NewsletterIssues::STATUS_QUEUED,
            'queued_at' => $now->format('Y-m-d H:i:s'),
        ]);

        return true;
    }

/**
 * The text of the weekly newsletter, or null when there is nothing to tell:
 * «O que vem aí» (the next `Newsletter.digestDays` days) and a section for
 * each module with something published since $since.
 *
 * @param \DateTimeImmutable $now Now (UTC).
 * @param \DateTimeImmutable $since Since (UTC).
 * @return string|null
 */
    public function digestBody(DateTimeImmutable $now, DateTimeImmutable $since): ?string {
        $limit = (int)Configure::read('Newsletter.digestItems');
        $until = $now->modify(sprintf('+%d days', (int)Configure::read('Newsletter.digestDays')));
        $upcoming = [];
        foreach (UpcomingDays::forCurrentTenant($limit) as $item) {
            $start = Content::toDisplayTimezone($item['starts_at']);
            if ($start !== null && $start > $until) {
                continue;
            }
            $upcoming[] = sprintf("%s\n%s · %s", $item['title'], NoticeStrip::when($item['starts_at'], $item['ends_at'], $now), TenantMail::url($item['url']));
        }
        $paragraphs = [];
        if ($upcoming !== []) {
            $paragraphs[] = 'O QUE VEM AÍ';
            array_push($paragraphs, ...$upcoming);
        }
        foreach (RecentContent::since($since, $limit) as $section) {
            $paragraphs[] = mb_strtoupper($section['label']);
            foreach ($section['items'] as $item) {
                $paragraphs[] = trim(sprintf("%s\n%s%s", $item['title'], $item['summary'] === '' ? '' : $item['summary'] . "\n", TenantMail::url($item['url'])));
            }
        }

        return $paragraphs === [] ? null : implode("\n\n", $paragraphs);
    }

/**
 * Sends to a batch of the subscribers still without it the issues queued,
 * the oldest first; an issue with nobody left is sent (with how many got it).
 *
 * @param \DateTimeImmutable $now Now (UTC).
 * @return int Emails sent.
 */
    public function sendQueued(DateTimeImmutable $now): int {
        $budget = (int)Configure::read('Newsletter.batchSize');
        $sent = 0;
        $issues = TableRegistry::get('Newsletter.NewsletterIssues');
        foreach ($issues->find()->where(['NewsletterIssues.status' => NewsletterIssues::STATUS_QUEUED])->order(['NewsletterIssues.id' => 'ASC'])->toArray() as $issue) {
            $room = $budget - $sent;
            if ($room <= 0) {
                break;
            }
            // One more than the room: whether someone is left for the next run.
            $pending = $this->_recipients($issue, $room + 1);
            foreach (array_slice($pending, 0, $room) as $subscriber) {
                $this->_deliver($issue, $subscriber, $now);
                $sent++;
            }
            if (count($pending) <= $room) {
                $this->_finish($issue, $now);
            }
        }

        return $sent;
    }

/**
 * Queues a message of the junta (it goes in the next runs).
 *
 * @param \Nata\ORM\Entity $issue Message.
 * @param int $userId Who sends it.
 * @return void
 */
    public function queue(Entity $issue, int $userId): void {
        TableRegistry::get('Newsletter.NewsletterIssues')->updateAll([
            'status' => NewsletterIssues::STATUS_QUEUED,
            'queued_at' => gmdate('Y-m-d H:i:s'),
            'sent_by' => $userId,
        ], ['id' => (int)$issue->id]);
    }

/**
 * Sends a message to the account of who is writing it, to see it before
 * sending it to everyone (the links to manage a subscription are examples).
 *
 * @param \Nata\ORM\Entity $issue Message.
 * @param \Nata\ORM\Entity $account The account (it has an email).
 * @return bool Whether it was sent.
 */
    public function sendTest(Entity $issue, Entity $account): bool {
        return Notifications::send(self::ISSUE, $account, ['test' => 'Este é um envio de teste: só foi para si.'] + $this->_vars($issue, TenantMail::url('/subscrever')));
    }

/**
 * Link to confirm, change or cancel a subscription.
 *
 * @param string $token Token.
 * @param string|null $leave Slug of a list to leave (the link at the end of its emails).
 * @return string URL.
 */
    public static function subscriberUrl(string $token, ?string $leave = null): string {
        return TenantMail::url('/subscrever/' . $token . ($leave === null ? '' : '?sair=' . $leave));
    }

/**
 * A new token for the link of a subscriber.
 *
 * @return string 43 URL-safe characters.
 */
    public static function newToken(): string {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

/**
 * Display timezone.
 *
 * @return \DateTimeZone
 */
    public static function zone(): DateTimeZone {
        return new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon'));
    }

/**
 * Queues an alert, unless it was already made.
 *
 * @param string $key Source key.
 * @param string $subject Subject.
 * @param array<int, string> $paragraphs Text.
 * @param string $url Path of its page.
 * @param \DateTimeImmutable $now Now (UTC).
 * @return bool Whether it was queued now.
 */
    private function _queueAlert(string $key, string $subject, array $paragraphs, string $url, DateTimeImmutable $now): bool {
        $issues = TableRegistry::get('Newsletter.NewsletterIssues');
        if ($issues->find()->where(['NewsletterIssues.source_key' => $key])->count() > 0) {
            return false;
        }
        $issues->save([
            'list' => 'alerts',
            'kind' => 'alert',
            'source_key' => $key,
            'subject' => mb_strimwidth($subject, 0, 200, '…'),
            'body' => implode("\n\n", array_unique(array_filter(array_map('trim', $paragraphs)))),
            'url' => $url === '' ? null : mb_substr($url, 0, 255),
            'status' => NewsletterIssues::STATUS_QUEUED,
            'queued_at' => $now->format('Y-m-d H:i:s'),
        ]);

        return true;
    }

/**
 * The subscribers of the list of an issue, confirmed before it was queued,
 * still without it.
 *
 * @param \Nata\ORM\Entity $issue Issue.
 * @param int $limit Most.
 * @return array<int, \Nata\ORM\Entity>
 */
    private function _recipients(Entity $issue, int $limit): array {
        $done = array_map(fn ($row) => (int)$row->subscriber_id, TableRegistry::get('Newsletter.NewsletterDeliveries')->find()->where(['NewsletterDeliveries.issue_id' => (int)$issue->id])->toArray());
        $queuedAt = $issue->queued_at instanceof DateTimeInterface ? $issue->queued_at->format('Y-m-d H:i:s') : (string)$issue->queued_at;
        $query = TableRegistry::get('Newsletter.NewsletterSubscribers')->find('ofList', ['list' => (string)$issue->list])
            ->andWhere(['NewsletterSubscribers.confirmed_at <=' => $queuedAt]);
        if ($done !== []) {
            $query->andWhere(['NewsletterSubscribers.id NOT IN' => $done]);
        }

        return $query->limit(max(1, $limit))->toArray();
    }

/**
 * Sends an issue to a subscriber and records it.
 *
 * @param \Nata\ORM\Entity $issue Issue.
 * @param \Nata\ORM\Entity $subscriber Subscriber.
 * @param \DateTimeImmutable $now Now (UTC).
 * @return void
 */
    private function _deliver(Entity $issue, Entity $subscriber, DateTimeImmutable $now): void {
        $id = (int)$subscriber->id;
        if (!isset($this->_tokens[$id])) {
            $this->_tokens[$id] = self::newToken();
            TableRegistry::get('Newsletter.NewsletterSubscribers')->updateAll(['token_hash' => hash('sha256', $this->_tokens[$id])], ['id' => $id]);
        }
        $slug = NewsletterSubscribers::LISTS[(string)$issue->list]['slug'] ?? null;
        Notifications::send(self::ISSUE, $subscriber, $this->_vars($issue, self::subscriberUrl($this->_tokens[$id]), self::subscriberUrl($this->_tokens[$id], $slug)), 'Newsletter', (int)$issue->id);
        TableRegistry::get('Newsletter.NewsletterDeliveries')->save([
            'issue_id' => (int)$issue->id,
            'subscriber_id' => $id,
            'sent_at' => $now->format('Y-m-d H:i:s'),
        ]);
    }

/**
 * Marks an issue as sent, with how many got it.
 *
 * @param \Nata\ORM\Entity $issue Issue.
 * @param \DateTimeImmutable $now Now (UTC).
 * @return void
 */
    private function _finish(Entity $issue, DateTimeImmutable $now): void {
        $count = TableRegistry::get('Newsletter.NewsletterDeliveries')->find()->where(['NewsletterDeliveries.issue_id' => (int)$issue->id])->count();
        TableRegistry::get('Newsletter.NewsletterIssues')->updateAll([
            'status' => NewsletterIssues::STATUS_SENT,
            'sent_at' => $now->format('Y-m-d H:i:s'),
            'recipients' => $count,
        ], ['id' => (int)$issue->id]);
    }

/**
 * Variables of the email of an issue.
 *
 * @param \Nata\ORM\Entity $issue Issue.
 * @param string $manageUrl Link to manage the subscription.
 * @param string|null $leaveUrl Link to leave the list of the issue.
 * @return array<string, mixed>
 */
    private function _vars(Entity $issue, string $manageUrl, ?string $leaveUrl = null): array {
        $list = (string)$issue->list;
        $why = $list === 'alerts'
            ? 'Recebe este email porque se inscreveu nos alertas da freguesia.'
            : 'Recebe este email porque se inscreveu na newsletter da freguesia.';

        return [
            'subject' => (string)$issue->subject,
            'body' => (string)$issue->body,
            'test' => '',
            'footer' => sprintf('%s Para deixar de receber %s: %s', $why, $list === 'alerts' ? 'os alertas' : 'a newsletter', $leaveUrl ?? $manageUrl),
            'manage' => sprintf('Para escolher o que recebe: %s', $manageUrl),
            'button' => (string)$issue->url === '' ? null : ['label' => 'Ver no site', 'url' => TenantMail::url((string)$issue->url)],
        ];
    }

/**
 * The columns of the lists from a choice: 1 for each list chosen, 0 for the
 * others.
 *
 * @param array<int, string> $lists Lists chosen.
 * @return array<string, int>
 */
    private static function _choice(array $lists): array {
        $choice = [];
        foreach (array_keys(NewsletterSubscribers::LISTS) as $list) {
            $choice[$list] = (int)in_array($list, array_map('strval', $lists), true);
        }

        return $choice;
    }

}
