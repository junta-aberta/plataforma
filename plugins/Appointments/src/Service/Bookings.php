<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Appointments\Service;

use App\Core\Auth\Email;
use App\Core\Features\Features;
use App\Core\Hours\OpeningHours;
use App\Core\Mail\TenantMail;
use App\Core\Notify\Notifications;
use App\Core\Tenancy\TenantContext;
use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Appointments at the junta's desk: the free times, booking, confirming,
 * cancelling, the reminder the day before and what is kept.
 *
 * The free times are the junta's opening hours (special days and holidays
 * included, App\Core\Hours\OpeningHours) cut in appointments of the
 * settings' length, each with as many places as desks, from now plus the
 * notice to the days ahead. Booked by a fregues with a session, or at the
 * desk by the junta, an appointment holds at once; booked without an account,
 * it waits for the link of the email (pending) and holds its place for
 * Appointments.confirmMinutes. The emails carry a link to see and cancel it.
 */
class Bookings {

    public const PENDING = 'pending';
    public const BOOKED = 'booked';
    public const CANCELLED = 'cancelled';
    public const ATTENDED = 'attended';
    public const MISSED = 'missed';

/**
 * The states, as the site writes them.
 *
 * @var array<string, string>
 */
    public const STATUSES = [
        self::PENDING => 'Por confirmar',
        self::BOOKED => 'Marcada',
        self::CANCELLED => 'Cancelada',
        self::ATTENDED => 'Atendida',
        self::MISSED => 'Faltou',
    ];

    public const CONFIRM = 'appointments.confirm';
    public const BOOKED_NOTICE = 'appointments.booked';
    public const REMINDER = 'appointments.reminder';
    public const CANCELLED_NOTICE = 'appointments.cancelled';

/**
 * The notifications of the module.
 *
 * @var array<int, string>
 */
    public const NOTIFICATIONS = [self::CONFIRM, self::BOOKED_NOTICE, self::REMINDER, self::CANCELLED_NOTICE];

/**
 * The moment of reference.
 *
 * @var \DateTimeImmutable
 */
    private DateTimeImmutable $_now;

/**
 * The service, at a moment.
 *
 * @param \DateTimeInterface|null $now Now (tests).
 */
    public function __construct(?DateTimeInterface $now = null) {
        $this->_now = DateTimeImmutable::createFromInterface($now ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('UTC'));
    }

/**
 * The settings of the current tenant (feature configuration over
 * Appointments.defaults): subjects, minutes, desks, notice_hours,
 * days_ahead, info.
 *
 * @return array{subjects: array<int, string>, minutes: int, desks: int, notice_hours: int, days_ahead: int, info: string}
 */
    public static function settings(): array {
        $config = Features::config('appointments') + (array)Configure::read('Appointments.defaults');
        $subjects = array_values(array_filter(array_map(fn ($subject): string => trim((string)$subject), (array)($config['subjects'] ?? [])), fn (string $subject): bool => $subject !== ''));

        return [
            'subjects' => $subjects,
            'minutes' => min(240, max(5, (int)($config['minutes'] ?? 15))),
            'desks' => min(20, max(1, (int)($config['desks'] ?? 1))),
            'notice_hours' => min(240, max(0, (int)($config['notice_hours'] ?? 2))),
            'days_ahead' => min(90, max(1, (int)($config['days_ahead'] ?? 30))),
            'info' => trim((string)($config['info'] ?? '')),
        ];
    }

/**
 * The days ahead with free times: Y-m-d => how many.
 *
 * @return array<string, int>
 */
    public function days(): array {
        $settings = self::settings();
        $zone = OpeningHours::zone();
        $today = $this->_now->setTimezone($zone);
        $taken = $this->_taken($today->format('Y-m-d'), $today->modify(sprintf('+%d days', $settings['days_ahead']))->format('Y-m-d'));
        $days = [];
        for ($offset = 0; $offset <= $settings['days_ahead']; $offset++) {
            $date = $today->modify(sprintf('+%d days', $offset))->format('Y-m-d');
            $count = count($this->_free($date, $taken[$date] ?? [], $settings));
            if ($count > 0) {
                $days[$date] = $count;
            }
        }

        return $days;
    }

/**
 * The free times of a day: 'HH:MM' => start timestamp. At the desk
 * ($desk), without the notice and on any day from today.
 *
 * @param string $date Day (Y-m-d, local).
 * @param bool $desk Booked by the junta.
 * @return array<string, int>
 */
    public function freeTimes(string $date, bool $desk = false): array {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [];
        }
        $settings = self::settings();
        $zone = OpeningHours::zone();
        $today = $this->_now->setTimezone($zone)->format('Y-m-d');
        $last = $this->_now->setTimezone($zone)->modify(sprintf('+%d days', $settings['days_ahead']))->format('Y-m-d');
        if ($date < $today || (!$desk && $date > $last)) {
            return [];
        }

        return $this->_free($date, $this->_taken($date, $date)[$date] ?? [], $desk ? ['notice_hours' => 0] + $settings : $settings);
    }

/**
 * Books an appointment. Without an account nor the junta, it waits for the
 * link of the email.
 *
 * @param array $data subject, date (Y-m-d), time (HH:MM), name, email, phone, notes.
 * @param int|null $userId The fregues with a session.
 * @param int|null $staffId The account of the junta booking it at the desk.
 * @return array{appointment: \Nata\ORM\Entity, token: string}|string The appointment and the token of its link, or why not (pt-PT).
 */
    public function book(array $data, ?int $userId = null, ?int $staffId = null): array|string {
        $settings = self::settings();
        $subject = trim((string)($data['subject'] ?? ''));
        if (!in_array($subject, $settings['subjects'], true)) {
            return 'Escolha o assunto.';
        }
        $date = (string)($data['date'] ?? '');
        $time = (string)($data['time'] ?? '');
        $free = $this->freeTimes($date, $staffId !== null);
        if (!isset($free[$time])) {
            return 'Essa hora já não está livre. Escolha outra.';
        }
        $email = trim((string)($data['email'] ?? '')) === '' ? null : Email::normalize((string)$data['email']);
        $confirmed = $userId !== null || $staffId !== null;
        $token = self::newToken();
        $startsAt = (new DateTimeImmutable('@' . $free[$time]))->setTimezone(new DateTimeZone('UTC'));
        $appointment = TableRegistry::get('Appointments.Appointments')->save([
            'user_id' => $userId,
            'subject' => $subject,
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->modify(sprintf('+%d minutes', $settings['minutes']))->format('Y-m-d H:i:s'),
            'name' => mb_substr(trim((string)($data['name'] ?? '')), 0, 150),
            'email' => $email,
            'phone' => trim((string)($data['phone'] ?? '')) === '' ? null : mb_substr(trim((string)$data['phone']), 0, 30),
            'notes' => trim((string)($data['notes'] ?? '')) === '' ? null : trim((string)$data['notes']),
            'status' => $confirmed ? self::BOOKED : self::PENDING,
            'token_hash' => hash('sha256', $token),
            'created_by' => $staffId,
            'confirmed_at' => $confirmed ? $this->_now->format('Y-m-d H:i:s') : null,
        ]);
        if ($email !== null) {
            $this->_notify($confirmed ? self::BOOKED_NOTICE : self::CONFIRM, $appointment, $token);
        }

        return ['appointment' => $appointment, 'token' => $token];
    }

/**
 * Confirms a pending appointment (the link of the email). After the hold
 * (Appointments.confirmMinutes), only if its time is still free.
 *
 * @param \Nata\ORM\Entity $appointment Appointment.
 * @param string $token The token of its link (for the email).
 * @return bool Whether it is booked now.
 */
    public function confirm(Entity $appointment, string $token): bool {
        if ((string)$appointment->status === self::BOOKED) {
            return true;
        }
        if ((string)$appointment->status !== self::PENDING || $this->_moment($appointment->starts_at) <= $this->_now->format('Y-m-d H:i:s')) {
            return false;
        }
        if (!$this->_holds($appointment)) {
            $local = Content::toDisplayTimezone($appointment->starts_at);
            $date = $local?->format('Y-m-d') ?? '';
            $taken = $this->_taken($date, $date)[$date] ?? [];
            if (($taken[$local?->format('H:i') ?? ''] ?? 0) >= self::settings()['desks']) {
                return false;
            }
        }
        TableRegistry::get('Appointments.Appointments')->updateAll(['status' => self::BOOKED, 'confirmed_at' => $this->_now->format('Y-m-d H:i:s')], ['id' => (int)$appointment->id]);
        $appointment->set(['status' => self::BOOKED]);
        if ($appointment->email !== null) {
            $this->_notify(self::BOOKED_NOTICE, $appointment, $token);
        }

        return true;
    }

/**
 * Cancels an appointment not yet past: by the person (the link of the email)
 * or by the junta (who then gets an email, when there is one).
 *
 * @param \Nata\ORM\Entity $appointment Appointment.
 * @param string $by 'person' or 'junta'.
 * @return bool Whether it was cancelled.
 */
    public function cancel(Entity $appointment, string $by): bool {
        if (!in_array((string)$appointment->status, [self::PENDING, self::BOOKED], true)) {
            return false;
        }
        TableRegistry::get('Appointments.Appointments')->updateAll(['status' => self::CANCELLED, 'cancelled_by' => $by === 'junta' ? 'junta' : 'person'], ['id' => (int)$appointment->id]);
        if ($by === 'junta' && (string)$appointment->status === self::BOOKED && $appointment->email !== null && $this->_moment($appointment->starts_at) > $this->_now->format('Y-m-d H:i:s')) {
            $this->_notify(self::CANCELLED_NOTICE, $appointment, null);
        }
        $appointment->set(['status' => self::CANCELLED]);

        return true;
    }

/**
 * Marks a booked appointment as attended or missed (or back to booked).
 *
 * @param \Nata\ORM\Entity $appointment Appointment.
 * @param string $status attended, missed or booked.
 * @return bool
 */
    public function mark(Entity $appointment, string $status): bool {
        if (!in_array($status, [self::ATTENDED, self::MISSED, self::BOOKED], true) || !in_array((string)$appointment->status, [self::BOOKED, self::ATTENDED, self::MISSED], true)) {
            return false;
        }
        TableRegistry::get('Appointments.Appointments')->updateAll(['status' => $status], ['id' => (int)$appointment->id]);

        return true;
    }

/**
 * The reminders of the day before (job appointments.reminders of
 * scheduled_run): to the booked appointments with an email that start in the
 * next 24 hours and were booked more than a day before, between the local
 * hours of Appointments.reminderHours, once.
 *
 * @return int Emails sent.
 */
    public function remind(): int {
        [$fromHour, $toHour] = (array)Configure::read('Appointments.reminderHours');
        $hour = (int)$this->_now->setTimezone(OpeningHours::zone())->format('G');
        if ($hour < (int)$fromHour || $hour >= (int)$toHour) {
            return 0;
        }
        $table = TableRegistry::get('Appointments.Appointments');
        $appointments = $table->find()->andWhere([
            'Appointments.status' => self::BOOKED,
            'Appointments.email IS NOT' => null,
            'Appointments.reminded_at IS' => null,
            'Appointments.starts_at >' => $this->_now->format('Y-m-d H:i:s'),
            'Appointments.starts_at <=' => $this->_now->modify('+24 hours')->format('Y-m-d H:i:s'),
        ])->toArray();
        $sent = 0;
        foreach ($appointments as $appointment) {
            $table->updateAll(['reminded_at' => $this->_now->format('Y-m-d H:i:s')], ['id' => (int)$appointment->id]);
            $bookedAt = $this->_moment($appointment->confirmed_at ?? $appointment->created);
            if ($bookedAt > (new DateTimeImmutable($this->_moment($appointment->starts_at), new DateTimeZone('UTC')))->modify('-24 hours')->format('Y-m-d H:i:s')) {
                continue;
            }
            // A new link: the hash of the old one is all that is kept.
            $token = self::newToken();
            $table->updateAll(['token_hash' => hash('sha256', $token)], ['id' => (int)$appointment->id]);
            $sent += $this->_notify(self::REMINDER, $appointment, $token) ? 1 : 0;
        }

        return $sent;
    }

/**
 * Deletes what is no longer kept (retention job): the appointments never
 * confirmed after their hold, and all of them Appointments.keepDays after
 * their day.
 *
 * @return int Deleted.
 */
    public function purge(): int {
        $table = TableRegistry::get('Appointments.Appointments');
        $holdEnd = $this->_now->modify(sprintf('-%d minutes', (int)Configure::read('Appointments.confirmMinutes')))->format('Y-m-d H:i:s');
        $deleted = (int)$table->deleteAll(['status' => self::PENDING, 'created <' => $holdEnd]);
        $deleted += (int)$table->deleteAll(['starts_at <' => $this->_now->modify(sprintf('-%d days', (int)Configure::read('Appointments.keepDays')))->format('Y-m-d H:i:s')]);

        return $deleted;
    }

/**
 * The address of an appointment's page (the link of the emails).
 *
 * @param string $token Token.
 * @return string
 */
    public static function url(string $token): string {
        return TenantMail::url('/marcar/' . $token);
    }

/**
 * A new token for the link of the emails (43 characters).
 *
 * @return string
 */
    public static function newToken(): string {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

/**
 * The free times of a day, with the places taken.
 *
 * @param string $date Day (Y-m-d).
 * @param array<string, int> $taken 'HH:MM' => taken.
 * @param array $settings Settings.
 * @return array<string, int>
 */
    private function _free(string $date, array $taken, array $settings): array {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [];
        }
        $ranges = TenantContext::current()->openingHours()->day($date)['ranges'];
        $earliest = $this->_now->getTimestamp() + (int)$settings['notice_hours'] * 3600;

        return Slots::compute($date, $ranges, $taken, (int)$settings['minutes'], (int)$settings['desks'], $earliest, OpeningHours::zone()->getName());
    }

/**
 * The places taken, by local day and time: booked, attended, missed and the
 * pending ones still holding their place.
 *
 * @param string $from First day (Y-m-d, local).
 * @param string $until Last day (Y-m-d, local).
 * @return array<string, array<string, int>> Y-m-d => 'HH:MM' => taken.
 */
    private function _taken(string $from, string $until): array {
        $zone = OpeningHours::zone();
        $start = (new DateTimeImmutable($from . ' 00:00:00', $zone))->setTimezone(new DateTimeZone('UTC'));
        $end = (new DateTimeImmutable($until . ' 00:00:00', $zone))->modify('+1 day')->setTimezone(new DateTimeZone('UTC'));
        $rows = TableRegistry::get('Appointments.Appointments')->find()->andWhere([
            'Appointments.starts_at >=' => $start->format('Y-m-d H:i:s'),
            'Appointments.starts_at <' => $end->format('Y-m-d H:i:s'),
            'Appointments.status IN' => [self::PENDING, self::BOOKED, self::ATTENDED, self::MISSED],
        ])->toArray();
        $taken = [];
        foreach ($rows as $row) {
            if ((string)$row->status === self::PENDING && !$this->_holds($row)) {
                continue;
            }
            $local = Content::toDisplayTimezone($row->starts_at);
            if ($local !== null) {
                $taken[$local->format('Y-m-d')][$local->format('H:i')] = ($taken[$local->format('Y-m-d')][$local->format('H:i')] ?? 0) + 1;
            }
        }

        return $taken;
    }

/**
 * Whether a pending appointment still holds its place.
 *
 * @param \Nata\ORM\Entity $appointment Appointment.
 * @return bool
 */
    private function _holds(Entity $appointment): bool {
        return $this->_moment($appointment->created) >= $this->_now->modify(sprintf('-%d minutes', (int)Configure::read('Appointments.confirmMinutes')))->format('Y-m-d H:i:s');
    }

/**
 * Sends an email about an appointment.
 *
 * @param string $key Notification.
 * @param \Nata\ORM\Entity $appointment Appointment (with an email).
 * @param string|null $token Token of its link (none for a cancellation).
 * @return bool Sent.
 */
    private function _notify(string $key, Entity $appointment, ?string $token): bool {
        $vars = [
            'subject' => (string)$appointment->subject,
            'when' => Content::format($appointment->starts_at, 'weekday') . ', às ' . Content::toDisplayTimezone($appointment->starts_at)?->format('H\hi'),
            'minutes' => (string)Configure::read('Appointments.confirmMinutes'),
            'place' => trim((string)TenantContext::current()->address) ?: (string)TenantContext::current()->name,
        ];
        if ($token !== null) {
            $vars['button'] = ['label' => $key === self::CONFIRM ? 'Confirmar a marcação' : 'Ver ou cancelar a marcação', 'url' => self::url($token)];
        }

        return Notifications::send($key, $appointment, $vars, 'Appointments', (int)$appointment->id);
    }

/**
 * A stored moment as Y-m-d H:i:s (UTC).
 *
 * @param mixed $value Value.
 * @return string
 */
    private function _moment(mixed $value): string {
        return $value instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s') : substr((string)$value, 0, 19);
    }

}
