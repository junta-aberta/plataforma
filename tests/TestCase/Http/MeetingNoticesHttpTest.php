<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Files\FileStorage;
use App\Core\Scheduler\ScheduledJobs;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Meetings\Service\MeetingNotices;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Email notices of the meetings (Meetings\Service\MeetingNotices, through
 * App\Core\Notify and nataphp/notify): the subscription from /reunioes,
 * confirmed, changed and cancelled through the emailed link; the notices of
 * a public meeting (scheduled, the eve, cancelled) and of the minutes go
 * once, only to the confirmed subscriptions of its orgao and only during the
 * day; each send is in the Notify ledger with the freguesia.
 */
class MeetingNoticesHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'avisos.localhost';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the meetings feature; the emails of this process start empty.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('avisos', ['email' => 'geral@avisos.example']);
        $this->setFeatures($this->_tenant, ['meetings' => true]);
        if (is_file(LOGS . 'email.log')) {
            file_put_contents(LOGS . 'email.log', '');
        }
    }

/**
 * Subscribing from the calendar: confirmed through the emailed link, the
 * orgaos changed there, a second subscription changes nothing, and the link
 * cancels it.
 *
 * @return void
 */
    public function testSubscriptionConfirmedChangedAndCancelled(): void {
        $this->get(self::HOST, '/reunioes');
        $this->assertStringContainsString('Receber os avisos por email', $this->body());
        $this->post(self::HOST, '/reunioes', ['meeting_subscription__main' => ['email' => 'nao-e-um-email', 'orgaos' => ['assembleia']]]);
        $this->assertSame(200, $this->statusCode());
        $this->post(self::HOST, '/reunioes', ['meeting_subscription__main' => ['email' => 'ana@exemplo.test', 'orgaos' => []]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame(0, $this->_subscriptionCount());

        $this->post(self::HOST, '/reunioes', ['meeting_subscription__main' => ['email' => ' Ana@Exemplo.TEST ', 'orgaos' => ['assembleia']]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $email = $this->_lastEmail();
        $this->assertSame('ana@exemplo.test', $email['to']);
        $this->assertSame('Confirme os avisos das reuniões', $email['subject']);
        $this->assertStringContainsString('avisos das reuniões da Assembleia de Freguesia', $email['body']);
        $link = $this->linkInLastEmail('/reunioes/avisos/');
        $subscription = $this->_subscription('ana@exemplo.test');
        $this->assertNull($subscription->confirmed_at);
        $this->assertSame(['assembleia'], $subscription->orgaoList());

        // The send is in the Notify ledger, with the freguesia.
        $delivery = TableRegistry::get('Notify.NotificationDeliveries')->find()->where(['definition_key' => MeetingNotices::SUBSCRIBE])->first();
        $this->assertSame('sent', $delivery->status);
        $this->assertSame((int)$this->_tenant->id, (int)$delivery->scope_id);

        $this->get(self::HOST, $link);
        $this->assertStringContainsString('Confirme que quer receber', $this->body());
        $this->post(self::HOST, $link, ['confirm' => '1']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertNotNull($this->_subscription('ana@exemplo.test')->confirmed_at);

        $this->get(self::HOST, $link);
        $this->assertStringContainsString('name="meeting_subscription__main[orgaos][]"', $this->body());
        $this->post(self::HOST, $link, ['meeting_subscription__main' => ['orgaos' => ['executivo', 'assembleia']]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(['executivo', 'assembleia'], $this->_subscription('ana@exemplo.test')->orgaoList());

        // Subscribing again: a link to manage it, the choice kept.
        $this->post(self::HOST, '/reunioes', ['meeting_subscription__main' => ['email' => 'ana@exemplo.test', 'orgaos' => ['executivo']]]);
        $this->assertSame('Já recebe os avisos das reuniões', $this->_lastEmail()['subject']);
        $this->assertSame(['executivo', 'assembleia'], $this->_subscription('ana@exemplo.test')->orgaoList());
        $this->get(self::HOST, $link);
        $this->assertSame(404, $this->statusCode());

        $link = $this->linkInLastEmail('/reunioes/avisos/');
        $this->get(self::HOST, $link);
        $this->post(self::HOST, $link, ['cancel' => '1']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(0, $this->_subscriptionCount());
    }

/**
 * The notices of the meetings go once, to the confirmed subscriptions of
 * their orgao, between the notice hours: scheduled, the eve, cancelled; the
 * minutes too (also of a meeting not open to the public).
 *
 * @return void
 */
    public function testNoticesGoOnceToTheirOrgao(): void {
        $this->assertArrayHasKey('meetings.notices', ScheduledJobs::all());
        $this->withTenant($this->_tenant, function () {
            $table = TableRegistry::get('Meetings.MeetingSubscriptions');
            $table->save(['email' => 'ana@exemplo.test', 'orgaos' => ['assembleia'], 'token_hash' => str_repeat('a', 64), 'confirmed_at' => '2030-01-01 00:00:00']);
            $table->save(['email' => 'rui@exemplo.test', 'orgaos' => ['executivo'], 'token_hash' => str_repeat('b', 64), 'confirmed_at' => '2030-01-01 00:00:00']);
            $table->save(['email' => 'nova@exemplo.test', 'orgaos' => ['executivo', 'assembleia'], 'token_hash' => str_repeat('c', 64), 'confirmed_at' => null]);
        });
        $session = $this->_meeting(['orgao' => 'assembleia', 'starts_at' => '2030-03-20 21:00:00', 'agenda' => "1. Contas de 2029\nPlano de atividades"]);
        $this->_meeting(['orgao' => 'executivo', 'starts_at' => '2030-03-21 18:00:00', 'public' => 0]);
        $this->_meeting(['orgao' => 'assembleia', 'starts_at' => '2030-03-22 21:00:00', 'published' => 0]);

        // At night, nothing; in the morning, the session to Ana only.
        $this->assertSame(0, $this->_run('2030-03-10 23:30:00'));
        $this->assertSame(1, $this->_run('2030-03-11 09:00:00'));
        $email = $this->_lastEmail();
        $this->assertSame('ana@exemplo.test', $email['to']);
        $this->assertSame('Sessão ordinária da Assembleia de Freguesia: quarta-feira, 20 de março de 2030, às 21:00', $email['subject']);
        $this->assertStringContainsString('Local: Salão Nobre.', $email['body']);
        $this->assertStringContainsString("Ordem do dia:\n1. Contas de 2029\n2. Plano de atividades", str_replace("\r\n", "\n", $email['body']));
        $this->assertStringContainsString('https://avisos.localhost/reunioes/' . $session->id, $email['body']);
        $this->assertMatchesRegularExpression('#https://avisos\.localhost/reunioes/avisos/[A-Za-z0-9_-]{43}#', $email['body']);
        $this->assertSame(0, $this->_run('2030-03-11 09:05:00'));

        // The eve.
        $this->assertSame(0, $this->_run('2030-03-18 10:00:00'));
        $this->assertSame(1, $this->_run('2030-03-19 10:00:00'));
        $this->assertSame('Amanhã: Sessão ordinária da Assembleia de Freguesia, às 21:00', $this->_lastEmail()['subject']);
        $this->assertSame(0, $this->_run('2030-03-19 10:05:00'));

        // Cancelled.
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Meetings.Meetings')->updateAll(['cancelled' => 1, 'cancel_reason' => 'Falta de quórum'], ['id' => (int)$session->id]));
        $this->assertSame(1, $this->_run('2030-03-19 12:00:00'));
        $email = $this->_lastEmail();
        $this->assertSame('Cancelada: Sessão ordinária da Assembleia de Freguesia de 20 de março de 2030', $email['subject']);
        $this->assertStringContainsString('Motivo: Falta de quórum', $email['body']);
        $this->assertSame(0, $this->_run('2030-03-19 12:05:00'));

        // The minutes of a meeting not open to the public: to Rui.
        $meeting = $this->_meeting(['orgao' => 'executivo', 'starts_at' => '2030-03-05 18:00:00', 'public' => 0]);
        $this->_addMinutes($meeting);
        $this->assertSame(1, $this->_run('2030-03-25 10:00:00'));
        $email = $this->_lastEmail();
        $this->assertSame('rui@exemplo.test', $email['to']);
        $this->assertSame('Ata da reunião ordinária da Junta de Freguesia de 5 de março de 2030', $email['subject']);
        $this->assertSame(0, $this->_run('2030-03-25 10:05:00'));

        // Nobody else got anything: 4 emails in all.
        $this->assertCount(4, $this->sentEmails());
    }

/**
 * The emails of this process (the notices are sent by the scheduled job,
 * here run in the test process).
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
 * Runs the notices at a moment (UTC), in the freguesia.
 *
 * @param string $now Moment (UTC).
 * @return int Emails sent.
 */
    private function _run(string $now): int {
        return $this->withTenant($this->_tenant, fn () => (new MeetingNotices())->run(new DateTimeImmutable($now, new DateTimeZone('UTC'))));
    }

/**
 * A published public ordinary meeting.
 *
 * @param array $values Values to change.
 * @return \Nata\ORM\Entity
 */
    private function _meeting(array $values): Entity {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Meetings.Meetings')->save($values + [
            'kind' => 'ordinary',
            'place' => 'Salão Nobre',
            'public' => 1,
            'published' => 1,
        ]));
    }

/**
 * Gives a meeting its minutes (a private file of the meetings).
 *
 * @param \Nata\ORM\Entity $meeting Meeting.
 * @return void
 */
    private function _addMinutes(Entity $meeting): void {
        $this->withTenant($this->_tenant, function () use ($meeting) {
            $source = TMP . 'ata-' . $meeting->id . '.pdf';
            file_put_contents($source, "%PDF-1.4\n%ata de teste\n");
            $file = FileStorage::storePrivate($source, 'ata.pdf', 'meetings', 'application/pdf');
            TableRegistry::get('Meetings.MeetingFiles')->save(['meeting_id' => (int)$meeting->id, 'kind' => 'minutes', 'file_id' => (int)$file->id, 'position' => 1]);
        });
    }

/**
 * A subscription by email.
 *
 * @param string $email Email.
 * @return \Nata\ORM\Entity
 */
    private function _subscription(string $email): Entity {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Meetings.MeetingSubscriptions')->find()->where(['MeetingSubscriptions.email' => $email])->first());
    }

/**
 * Number of subscriptions.
 *
 * @return int
 */
    private function _subscriptionCount(): int {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Meetings.MeetingSubscriptions')->find()->count());
    }

}
