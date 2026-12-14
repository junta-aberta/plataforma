<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\Roles;
use App\Core\Features\Features;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\View\Helper\Content;
use Appointments\Service\Bookings;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Appointments at the junta's desk through real requests: booked without an
 * account (waits for the link of the email, holds its time, then confirmed
 * and cancelled by the link), a time already taken refused, booked at the
 * desk without an email, the agenda of the day with its states and the
 * junta's cancellation by email, the reminder of the day before, what is
 * deleted, another freguesia's appointment out of reach, 404 with the
 * feature off.
 */
class AppointmentsHttpTest extends HttpTestCase {

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Host of the freguesia.
 *
 * @var string
 */
    private const HOST = 'marcar.localhost';

/**
 * Host of the other freguesia.
 *
 * @var string
 */
    private const OTHER_HOST = 'outra-marcar.localhost';

/**
 * The freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * The other freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_otherTenant;

/**
 * Two freguesias open every day from 8h to 20h, with the feature (one
 * desk, 30-minute appointments, no notice) and an administrator each.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $week = array_fill_keys(range(1, 7), [['08:00', '20:00']]);
        $this->_tenant = $this->createTenant('marcar', ['domain' => self::HOST, 'opening_hours' => $week, 'address' => 'Largo da Junta, 1']);
        $this->_otherTenant = $this->createTenant('outra-marcar', ['domain' => self::OTHER_HOST, 'opening_hours' => $week]);
        foreach ([$this->_tenant, $this->_otherTenant] as $tenant) {
            $this->withTenant($tenant, fn () => Features::set('appointments', true, ['subjects' => ['Atestados', 'Recenseamento'], 'minutes' => 30, 'desks' => 1, 'notice_hours' => 0, 'days_ahead' => 14]));
            $this->_account($tenant);
        }
        if (is_file(LOGS . 'email.log')) {
            file_put_contents(LOGS . 'email.log', '');
        }
    }

/**
 * Without an account: the email's link confirms it; meanwhile its time is
 * held; the same link shows and cancels it, and the time is free again.
 *
 * @return void
 */
    public function testBookConfirmAndCancel(): void {
        [$date, $time] = $this->_freeTime();
        $this->get(self::HOST, '/marcar?dia=' . $date);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('aria-current="date"', $this->body());
        $this->assertStringContainsString('value="' . $time . '"', $this->body());

        $this->post(self::HOST, '/marcar?dia=' . $date, ['appointment__book' => ['subject' => 'Atestados', 'time' => $time, 'name' => 'Ana Exemplo', 'email' => 'ana@exemplo.test', 'phone' => '910000000']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/marcar/enviada', (string)$this->location());
        $email = $this->_lastEmail();
        $this->assertSame('ana@exemplo.test', $email['to']);
        $this->assertSame('Confirme a sua marcação', $email['subject']);
        $this->assertStringContainsString('Atestados', $email['body']);
        $link = $this->linkInLastEmail('/marcar/');
        $this->assertSame(Bookings::PENDING, (string)$this->_appointment()->status);
        $this->assertArrayNotHasKey($time, $this->_free($date), 'Held while waiting for the link.');

        $this->get(self::HOST, $link);
        $this->assertStringContainsString('Confirmar a marcação', $this->body());
        $this->post(self::HOST, $link, ['confirm' => '1']);
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, $link);
        $this->assertStringContainsString('Marcação confirmada', $this->body());
        $this->assertStringContainsString('Marcada', $this->body());
        $this->assertSame('Atendimento marcado: ' . $this->_when($date, $time), $this->_lastEmail()['subject']);
        $this->assertStringContainsString('Largo da Junta, 1', $this->_lastEmail()['body']);

        $this->post(self::HOST, $link, ['cancel' => '1']);
        $this->get(self::HOST, $link);
        $this->assertStringContainsString('Marcação cancelada', $this->body());
        $this->assertSame(Bookings::CANCELLED, (string)$this->_appointment()->status);
        $this->assertArrayHasKey($time, $this->_free($date), 'Free again.');

        $this->get(self::HOST, '/marcar/' . str_repeat('a', 43));
        $this->assertSame(404, $this->statusCode());
    }

/**
 * A time already taken (one desk) is refused, with the form kept; a time
 * not of the list too.
 *
 * @return void
 */
    public function testTakenTimeRefused(): void {
        [$date, $time] = $this->_freeTime();
        $this->get(self::HOST, '/marcar?dia=' . $date);
        $this->post(self::HOST, '/marcar?dia=' . $date, ['appointment__book' => ['subject' => 'Atestados', 'time' => $time, 'name' => 'Ana Exemplo', 'email' => 'ana@exemplo.test']]);
        $this->assertSame(303, $this->statusCode());
        $this->post(self::HOST, '/marcar?dia=' . $date, ['appointment__book' => ['subject' => 'Atestados', 'time' => $time, 'name' => 'Rui Exemplo', 'email' => 'rui@exemplo.test']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame(1, $this->withTenant($this->_tenant, fn (): int => TableRegistry::get('Appointments.Appointments')->find()->count()));
        $this->post(self::HOST, '/marcar?dia=' . $date, ['appointment__book' => ['subject' => 'Outra coisa', 'time' => '03:15', 'name' => 'Rui Exemplo', 'email' => 'rui@exemplo.test']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame(1, $this->withTenant($this->_tenant, fn (): int => TableRegistry::get('Appointments.Appointments')->find()->count()));
    }

/**
 * At the desk: booked at once, without an email; the agenda of the day, the
 * states, the junta's cancellation by email; the settings.
 *
 * @return void
 */
    public function testDeskAndAgenda(): void {
        [$date, $time] = $this->_freeTime();
        $this->_login(self::HOST);
        $this->get(self::HOST, '/gestao/marcacoes/nova?dia=' . $date);
        $this->assertSame(200, $this->statusCode());
        $this->post(self::HOST, '/gestao/marcacoes/nova?dia=' . $date, ['appointment__book' => ['subject' => 'Recenseamento', 'time' => $time, 'name' => 'Rui ao Balcão', 'phone' => '253000000']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame([], $this->sentEmails(), 'No email: none given.');
        $desk = $this->_appointment();
        $this->assertSame(Bookings::BOOKED, (string)$desk->status);

        [, $second] = $this->_freeTime($date);
        $this->withTenant($this->_tenant, fn () => (new Bookings())->book(['subject' => 'Atestados', 'date' => $date, 'time' => $second, 'name' => 'Ana Exemplo', 'email' => 'ana@exemplo.test'], null, 1));
        file_put_contents(LOGS . 'email.log', '');

        $this->get(self::HOST, '/gestao/marcacoes?dia=' . $date);
        $body = $this->body();
        $this->assertStringContainsString('Rui ao Balcão', $body);
        $this->assertStringContainsString('253000000', $body);
        $this->assertStringContainsString('Ana Exemplo', $body);
        $this->post(self::HOST, '/gestao/marcacoes/' . $desk->id . '/estado', ['status' => 'attended']);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(Bookings::ATTENDED, (string)$this->_appointment('Rui ao Balcão')->status);

        $ana = $this->_appointment('Ana Exemplo');
        $this->post(self::HOST, '/gestao/marcacoes/' . $ana->id . '/estado', ['status' => 'cancelled']);
        $this->get(self::HOST, '/gestao/marcacoes?dia=' . $date);
        $this->assertStringContainsString('Ana Exemplo: cancelada. Enviámos um email à pessoa.', $this->body());
        $this->assertSame('Atendimento cancelado: ' . $this->_when($date, $second), $this->_lastEmail()['subject']);

        $this->post(self::HOST, '/gestao/marcacoes/configuracao', ['appointment_settings__main' => ['subjects' => "Atestados\n\nLicenças de canídeos\n", 'minutes' => '15', 'desks' => '2', 'notice_hours' => '0', 'days_ahead' => '7', 'info' => 'Traga o cartão de cidadão.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        Features::clearCache();
        $settings = $this->withTenant($this->_tenant, fn (): array => Bookings::settings());
        $this->assertSame(['Atestados', 'Licenças de canídeos'], $settings['subjects']);
        $this->assertSame(2, $settings['desks']);
        $this->get(self::HOST, '/marcar');
        $this->assertStringContainsString('Traga o cartão de cidadão.', $this->body());
    }

/**
 * The reminder of the day before, once, to whom booked more than a day
 * before; then what is kept: an unconfirmed one after its hold, all of them
 * Appointments.keepDays after their day.
 *
 * @return void
 */
    public function testReminderAndPurge(): void {
        $now = new DateTimeImmutable('2026-12-14 10:00:00', new DateTimeZone('Europe/Lisbon'));
        $this->withTenant($this->_tenant, function () use ($now): void {
            $table = TableRegistry::get('Appointments.Appointments');
            $base = ['subject' => 'Atestados', 'name' => 'Ana Exemplo', 'email' => 'ana@exemplo.test', 'token_hash' => str_repeat('0', 64)];
            $table->save(['status' => 'booked', 'starts_at' => '2026-12-15 09:00:00', 'ends_at' => '2026-12-15 09:30:00', 'confirmed_at' => '2026-12-10 10:00:00'] + $base);
            $table->save(['name' => 'Rui de Ontem', 'status' => 'booked', 'starts_at' => '2026-12-15 09:30:00', 'ends_at' => '2026-12-15 10:00:00', 'confirmed_at' => '2026-12-14 09:45:00'] + $base);
            $table->save(['name' => 'Por Confirmar', 'status' => 'pending', 'starts_at' => '2026-12-16 09:30:00', 'ends_at' => '2026-12-16 10:00:00'] + $base);
            // Created at the test's «now», not the clock's: the hold counts from it.
            $table->updateAll(['created' => '2026-12-14 10:00:00'], ['name' => 'Por Confirmar']);
            $table->save(['name' => 'Antiga', 'status' => 'attended', 'starts_at' => '2026-08-01 09:30:00', 'ends_at' => '2026-08-01 10:00:00'] + $base);
        });
        $sent = $this->withTenant($this->_tenant, fn (): int => (new Bookings($now))->remind());
        $this->assertSame(1, $sent, 'Not to whom booked less than a day before.');
        $this->assertSame('Lembrete: atendimento terça-feira, 15 de dezembro, às 09h00', $this->_lastEmail()['subject']);
        $this->assertSame(0, $this->withTenant($this->_tenant, fn (): int => (new Bookings($now))->remind()), 'Once.');
        $this->assertSame(0, $this->withTenant($this->_tenant, fn (): int => (new Bookings($now->setTime(22, 0)))->remind()), 'Not at night.');

        $deleted = $this->withTenant($this->_tenant, fn (): int => (new Bookings($now->modify('+2 hours')))->purge());
        $this->assertSame(2, $deleted, 'The unconfirmed one after its hold (created now, so 2 hours later) and August\'s.');
    }

/**
 * Another freguesia's appointment is out of reach; with the feature off,
 * 404.
 *
 * @return void
 */
    public function testIsolationAndFeature(): void {
        [$date, $time] = $this->_freeTime();
        $this->withTenant($this->_tenant, fn () => (new Bookings())->book(['subject' => 'Atestados', 'date' => $date, 'time' => $time, 'name' => 'Ana Exemplo'], null, 1));
        $appointment = $this->_appointment();
        $this->_login(self::OTHER_HOST);
        $this->get(self::OTHER_HOST, '/gestao/marcacoes?dia=' . $date);
        $this->assertStringNotContainsString('Ana Exemplo', $this->body());
        $this->post(self::OTHER_HOST, '/gestao/marcacoes/' . $appointment->id . '/estado', ['status' => 'cancelled']);
        $this->assertSame(404, $this->statusCode());

        $this->setFeatures($this->_otherTenant, ['appointments' => false]);
        $this->get(self::OTHER_HOST, '/marcar');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * A free time of a day ahead (tomorrow or later: never one about to pass).
 *
 * @param string|null $date The day, or the first with free times after today.
 * @return array{0: string, 1: string} Day and time.
 */
    private function _freeTime(?string $date = null): array {
        if ($date === null) {
            $today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon')))->format('Y-m-d');
            $days = array_values(array_filter(array_keys($this->withTenant($this->_tenant, fn (): array => (new Bookings())->days())), fn (string $day): bool => $day > $today));
            $this->assertNotEmpty($days);
            $date = $days[0];
        }
        $times = array_keys($this->_free($date));
        $this->assertNotEmpty($times);

        return [$date, (string)$times[0]];
    }

/**
 * The free times of a day.
 *
 * @param string $date Day.
 * @return array<string, int>
 */
    private function _free(string $date): array {
        return $this->withTenant($this->_tenant, fn (): array => (new Bookings())->freeTimes($date));
    }

/**
 * The day and time as the emails write them.
 *
 * @param string $date Day.
 * @param string $time Time.
 * @return string
 */
    private function _when(string $date, string $time): string {
        return $this->withTenant($this->_tenant, fn (): string => Content::format(new DateTimeImmutable($date . ' ' . $time, new DateTimeZone('Europe/Lisbon')), 'weekday')) . ', às ' . str_replace(':', 'h', $time);
    }

/**
 * The (last) appointment of the freguesia, or the one of a name.
 *
 * @param string|null $name Name.
 * @return \Nata\ORM\Entity
 */
    private function _appointment(?string $name = null) {
        $appointment = $this->withTenant($this->_tenant, function () use ($name) {
            $query = TableRegistry::get('Appointments.Appointments')->find()->order(['Appointments.id' => 'DESC']);
            if ($name !== null) {
                $query->andWhere(['Appointments.name' => $name]);
            }

            return $query->first();
        });
        $this->assertNotNull($appointment);

        return $appointment;
    }

/**
 * The emails of the server and of this process (the reminders are sent by
 * the scheduled job, here run in the test process).
 *
 * @return array<int, array{to: string, subject: string, body: string}>
 */
    protected function sentEmails(): array {
        $emails = parent::sentEmails();
        if (is_file(LOGS . 'email.log')) {
            foreach (preg_split('/^==== .+ ====\R/m', (string)file_get_contents(LOGS . 'email.log'), -1, PREG_SPLIT_NO_EMPTY) as $entry) {
                preg_match('/^To: (.*)\R+Subject: (.*)\R/', $entry, $match);
                $emails[] = ['to' => $match[1] ?? '', 'subject' => $match[2] ?? '', 'body' => $entry];
            }
        }

        return $emails;
    }

/**
 * The last email sent.
 *
 * @return array{to: string, subject: string, body: string}
 */
    private function _lastEmail(): array {
        $emails = $this->sentEmails();
        $this->assertNotEmpty($emails, 'No email was sent.');

        return $emails[count($emails) - 1];
    }

/**
 * Logs in as the administrator of a freguesia.
 *
 * @param string $host Host.
 * @return void
 */
    private function _login(string $host): void {
        $this->_cookies = [];
        $this->get($host, '/entrar');
        $this->post($host, '/entrar', ['auth__login' => ['email' => 'admin@marcar.example', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), 'Login on ' . $host);
    }

/**
 * Creates the administrator of the junta of a freguesia.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @return void
 */
    private function _account(Tenant $tenant): void {
        $this->withTenant($tenant, function (): void {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'admin@marcar.example',
                'name' => 'Administração',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::JUNTA_ADMIN, Actor::console(new ConsoleCommand()));
        });
    }

}
