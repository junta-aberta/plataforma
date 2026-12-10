<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Meetings\Service;

use App\Core\Auth\Email;
use App\Core\Mail\TenantMail;
use App\Core\Notify\Notifications;
use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Meetings\Model\Table\Meetings;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The email notices of the meetings, through App\Core\Notify: a resident
 * subscribes an email to the orgaos they follow (confirmed through the
 * emailed link, which also changes or cancels it), and each confirmed
 * subscription gets, once per meeting, the notice that a public meeting was
 * scheduled, a reminder the day before, the notice that it was cancelled and
 * the notice that its minutes are on the site.
 *
 * The notices go from the scheduled job `meetings.notices` (run()), only
 * between `Meetings.noticeHours`, so a meeting saved at night is announced in
 * the morning and the junta can still correct it in the minutes after saving.
 * The meeting keeps when each notice went (announced_at, reminded_at,
 * cancellation_sent_at, minutes_sent_at): never twice.
 */
class MeetingNotices {

    public const SUBSCRIBE = 'meetings.subscribe';
    public const ALREADY_SUBSCRIBED = 'meetings.already_subscribed';
    public const ANNOUNCED = 'meetings.announced';
    public const REMINDER = 'meetings.reminder';
    public const CANCELLED = 'meetings.cancelled';
    public const MINUTES = 'meetings.minutes';

/**
 * Every notification of the module (registered in its bootstrap).
 *
 * @var array<int, string>
 */
    public const NOTIFICATIONS = [self::SUBSCRIBE, self::ALREADY_SUBSCRIBED, self::ANNOUNCED, self::REMINDER, self::CANCELLED, self::MINUTES];

/**
 * Tokens of the links given in this run: subscription id => token (one
 * link per subscription and run, so the emails of one run all work).
 *
 * @var array<int, string>
 */
    private array $_tokens = [];

/**
 * Subscribes an email to some orgaos and sends the confirmation link. An
 * email not confirmed yet gets the new choice and a new link; a confirmed one
 * keeps its choice and gets a link to manage it. The answer to the visitor is
 * always the same.
 *
 * @param string $email Email.
 * @param array<int, string> $orgaos Orgaos (Meetings::ORGAOS keys).
 * @return void
 */
    public function subscribe(string $email, array $orgaos): void {
        $table = TableRegistry::get('Meetings.MeetingSubscriptions');
        $email = Email::normalize($email);
        $orgaos = array_values(array_intersect(array_keys(Meetings::ORGAOS), $orgaos));
        $token = self::newToken();
        $subscription = $table->find()->where(['MeetingSubscriptions.email' => $email])->first();
        if ($subscription === null) {
            $subscription = $table->save(['email' => $email, 'orgaos' => $orgaos, 'token_hash' => hash('sha256', $token), 'confirmed_at' => null]);
        } elseif ($subscription->confirmed_at === null) {
            $table->updateAll(['orgaos' => json_encode($orgaos), 'token_hash' => hash('sha256', $token)], ['id' => (int)$subscription->id]);
            $subscription = $table->get((int)$subscription->id);
        } else {
            $table->updateAll(['token_hash' => hash('sha256', $token)], ['id' => (int)$subscription->id]);
        }
        $confirmed = $subscription->confirmed_at !== null;
        Notifications::send($confirmed ? self::ALREADY_SUBSCRIBED : self::SUBSCRIBE, $subscription, [
            'orgaos' => $subscription->orgaosSentence(),
            'button' => ['label' => $confirmed ? 'Gerir a inscrição' : 'Confirmar', 'url' => self::subscriptionUrl($token)],
        ]);
    }

/**
 * Confirms a subscription.
 *
 * @param \Nata\ORM\Entity $subscription Subscription.
 * @return void
 */
    public function confirm(Entity $subscription): void {
        if ($subscription->confirmed_at === null) {
            TableRegistry::get('Meetings.MeetingSubscriptions')->updateAll(['confirmed_at' => gmdate('Y-m-d H:i:s')], ['id' => (int)$subscription->id]);
        }
    }

/**
 * Changes the orgaos of a subscription.
 *
 * @param \Nata\ORM\Entity $subscription Subscription.
 * @param array<int, string> $orgaos Orgaos (at least one known key).
 * @return void
 */
    public function changeOrgaos(Entity $subscription, array $orgaos): void {
        $orgaos = array_values(array_intersect(array_keys(Meetings::ORGAOS), $orgaos));
        TableRegistry::get('Meetings.MeetingSubscriptions')->updateAll(['orgaos' => json_encode($orgaos)], ['id' => (int)$subscription->id]);
    }

/**
 * Deletes a subscription.
 *
 * @param \Nata\ORM\Entity $subscription Subscription.
 * @return void
 */
    public function unsubscribe(Entity $subscription): void {
        TableRegistry::get('Meetings.MeetingSubscriptions')->delete($subscription);
    }

/**
 * Deletes the subscriptions never confirmed and created before $before.
 *
 * @param \DateTimeInterface $before Limit (UTC).
 * @return int Subscriptions deleted.
 */
    public function purgeUnconfirmed(DateTimeInterface $before): int {
        return (int)TableRegistry::get('Meetings.MeetingSubscriptions')->deleteAll([
            'confirmed_at IS' => null,
            'created <' => $before->format('Y-m-d H:i:s'),
        ]);
    }

/**
 * Sends the notices that are due (scheduled job): new public meetings,
 * the reminders of tomorrow's, the cancellations and the minutes. Nothing
 * outside `Meetings.noticeHours` (local time).
 *
 * @param \DateTimeInterface|null $now Now (tests).
 * @return int Emails sent.
 */
    public function run(?DateTimeInterface $now = null): int {
        $now = DateTimeImmutable::createFromInterface($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('UTC'));
        $local = $now->setTimezone(self::_zone());
        [$fromHour, $toHour] = (array)Configure::read('Meetings.noticeHours');
        $hour = (int)$local->format('G');
        if ($hour < (int)$fromHour || $hour >= (int)$toHour) {
            return 0;
        }
        $this->_tokens = [];

        return $this->_announce($now) + $this->_remind($now) + $this->_cancellations($now) + $this->_minutes($now);
    }

/**
 * Link to confirm, change or cancel a subscription.
 *
 * @param string $token Token.
 * @return string URL.
 */
    public static function subscriptionUrl(string $token): string {
        return TenantMail::url('/reunioes/avisos/' . $token);
    }

/**
 * A new token for the link of a subscription.
 *
 * @return string 43 URL-safe characters.
 */
    public static function newToken(): string {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

/**
 * The public meetings to come not announced yet. A meeting less than
 * `Meetings.reminderSkipHours` away gets no reminder later: the notice is
 * enough.
 *
 * @param \DateTimeImmutable $now Now (UTC).
 * @return int Emails sent.
 */
    private function _announce(DateTimeImmutable $now): int {
        $sent = 0;
        $meetings = $this->_publicMeetings()->andWhere([
            'Meetings.cancelled' => 0,
            'Meetings.announced_at IS' => null,
            'Meetings.starts_at >' => $now->format('Y-m-d H:i:s'),
        ])->toArray();
        foreach ($meetings as $meeting) {
            $sent += $this->_notifyAll(self::ANNOUNCED, $meeting);
            $startsAt = $meeting->starts_at instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($meeting->starts_at) : new DateTimeImmutable((string)$meeting->starts_at, new DateTimeZone('UTC'));
            $soon = $startsAt <= $now->modify(sprintf('+%d hours', (int)Configure::read('Meetings.reminderSkipHours')));
            $this->_mark($meeting, ['announced_at' => $now] + ($soon ? ['reminded_at' => $now] : []));
        }

        return $sent;
    }

/**
 * The public meetings of tomorrow (local day) already announced.
 *
 * @param \DateTimeImmutable $now Now (UTC).
 * @return int Emails sent.
 */
    private function _remind(DateTimeImmutable $now): int {
        $tomorrow = $now->setTimezone(self::_zone())->modify('+1 day')->setTime(0, 0);
        $sent = 0;
        $meetings = $this->_publicMeetings()->andWhere([
            'Meetings.cancelled' => 0,
            'Meetings.announced_at IS NOT' => null,
            'Meetings.reminded_at IS' => null,
            'Meetings.starts_at >=' => self::_utc($tomorrow),
            'Meetings.starts_at <' => self::_utc($tomorrow->modify('+1 day')),
        ])->toArray();
        foreach ($meetings as $meeting) {
            $sent += $this->_notifyAll(self::REMINDER, $meeting);
            $this->_mark($meeting, ['reminded_at' => $now]);
        }

        return $sent;
    }

/**
 * The announced meetings to come that were cancelled.
 *
 * @param \DateTimeImmutable $now Now (UTC).
 * @return int Emails sent.
 */
    private function _cancellations(DateTimeImmutable $now): int {
        $sent = 0;
        $meetings = $this->_publicMeetings()->andWhere([
            'Meetings.cancelled' => 1,
            'Meetings.announced_at IS NOT' => null,
            'Meetings.cancellation_sent_at IS' => null,
            'Meetings.starts_at >' => $now->format('Y-m-d H:i:s'),
        ])->toArray();
        foreach ($meetings as $meeting) {
            $sent += $this->_notifyAll(self::CANCELLED, $meeting);
            $this->_mark($meeting, ['cancellation_sent_at' => $now]);
        }

        return $sent;
    }

/**
 * The published meetings of the last `Meetings.minutesNoticeMaxDays` whose
 * minutes are on the site (also the meetings not open to the public: their
 * minutes are).
 *
 * @param \DateTimeImmutable $now Now (UTC).
 * @return int Emails sent.
 */
    private function _minutes(DateTimeImmutable $now): int {
        $meetingIds = array_map(
            fn ($row) => (int)$row->meeting_id,
            TableRegistry::get('Meetings.MeetingFiles')->find()->where(['MeetingFiles.kind' => 'minutes'])->toArray()
        );
        if ($meetingIds === []) {
            return 0;
        }
        $sent = 0;
        $meetings = TableRegistry::get('Meetings.Meetings')->find('published')->andWhere([
            'Meetings.id IN' => $meetingIds,
            'Meetings.minutes_sent_at IS' => null,
            'Meetings.starts_at >=' => $now->modify(sprintf('-%d days', (int)Configure::read('Meetings.minutesNoticeMaxDays')))->format('Y-m-d H:i:s'),
            'Meetings.starts_at <=' => $now->format('Y-m-d H:i:s'),
        ])->toArray();
        foreach ($meetings as $meeting) {
            $sent += $this->_notifyAll(self::MINUTES, $meeting);
            $this->_mark($meeting, ['minutes_sent_at' => $now]);
        }

        return $sent;
    }

/**
 * Sends a notice of a meeting to every confirmed subscription of its orgao.
 *
 * @param string $key Notification.
 * @param \Nata\ORM\Entity $meeting Meeting.
 * @return int Emails sent.
 */
    private function _notifyAll(string $key, Entity $meeting): int {
        $table = TableRegistry::get('Meetings.MeetingSubscriptions');
        $vars = $this->_meetingVars($key, $meeting);
        $sent = 0;
        foreach ($table->following((string)$meeting->orgao) as $subscription) {
            $id = (int)$subscription->id;
            if (!isset($this->_tokens[$id])) {
                $this->_tokens[$id] = self::newToken();
                $table->updateAll(['token_hash' => hash('sha256', $this->_tokens[$id])], ['id' => $id]);
            }
            $subscriptionVars = [
                'orgaos' => $subscription->orgaosSentence(),
                'manage_url' => self::subscriptionUrl($this->_tokens[$id]),
            ];
            if (Notifications::send($key, $subscription, $subscriptionVars + $vars, 'Meetings', (int)$meeting->id)) {
                $sent++;
            }
        }

        return $sent;
    }

/**
 * Variables of the templates for a meeting.
 *
 * @param string $key Notification.
 * @param \Nata\ORM\Entity $meeting Meeting.
 * @return array<string, mixed>
 */
    private function _meetingVars(string $key, Entity $meeting): array {
        $agenda = $meeting->agendaItems();
        $lines = [];
        foreach ($agenda as $number => $item) {
            $lines[] = sprintf('%d. %s', $number + 1, $item);
        }
        $url = TenantMail::url('/reunioes/' . (int)$meeting->id);

        return [
            'title' => $meeting->title(),
            'title_in_sentence' => $meeting->titleInSentence(),
            'minutes_title' => $meeting->minutesTitle(),
            'date' => Content::format($meeting->starts_at, 'date'),
            'when' => Content::format($meeting->starts_at, 'weekdayYear') . ', às ' . Content::format($meeting->starts_at, 'time'),
            'time' => Content::format($meeting->starts_at, 'time'),
            'place' => (string)$meeting->place,
            'agenda' => $lines === [] ? '' : "Ordem do dia:\n" . implode("\n", $lines),
            'notes' => trim((string)$meeting->notes),
            'reason' => trim((string)$meeting->cancel_reason) === '' ? '' : 'Motivo: ' . trim((string)$meeting->cancel_reason),
            'button' => ['label' => $key === self::MINUTES ? 'Ver a ata' : 'Ver a reunião', 'url' => $url],
        ];
    }

/**
 * Records when notices went.
 *
 * @param \Nata\ORM\Entity $meeting Meeting.
 * @param array<string, \DateTimeImmutable> $columns Column => moment (UTC).
 * @return void
 */
    private function _mark(Entity $meeting, array $columns): void {
        TableRegistry::get('Meetings.Meetings')->updateAll(array_map(fn (DateTimeImmutable $moment) => $moment->format('Y-m-d H:i:s'), $columns), ['id' => (int)$meeting->id]);
    }

/**
 * The published meetings open to the public.
 *
 * @return \Nata\ORM\Query
 */
    private function _publicMeetings() {
        return TableRegistry::get('Meetings.Meetings')->find('published')->andWhere(['Meetings.public' => 1]);
    }

/**
 * Display timezone.
 *
 * @return \DateTimeZone
 */
    private static function _zone(): DateTimeZone {
        return new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon'));
    }

/**
 * A local moment as UTC (Y-m-d H:i:s).
 *
 * @param \DateTimeImmutable $moment Moment.
 * @return string
 */
    private static function _utc(DateTimeImmutable $moment): string {
        return $moment->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

}
