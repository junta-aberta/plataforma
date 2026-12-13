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
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Newsletter\Service\Mailings;
use TestCase\HttpTestCase;

/**
 * Alerts and newsletter (plugins/Newsletter) through real requests: the
 * subscription from /subscrever, confirmed, changed with the switches, one
 * list left from the link of an email and cancelled; the alerts of an urgent
 * notice and the weekly newsletter, sent once, only to the confirmed
 * subscribers of each list and only during the day; a message of the junta
 * written by staff (test, sent for review) and sent by the executivo (in the
 * audit log); 404 without the feature.
 */
class NewsletterHttpTest extends HttpTestCase {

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
    private const HOST = 'novidades.localhost';

/**
 * The freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * A freguesia with the newsletter, the notices and the news; a staff account
 * and an executivo; the emails of this process start empty.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('novidades', ['domain' => self::HOST, 'email' => 'geral@novidades.example']);
        $this->setFeatures($this->_tenant, ['newsletter' => true, 'notices' => true, 'news' => true]);
        $this->_account('balcao@novidades.example', Roles::STAFF);
        $this->_account('presidente@novidades.example', Roles::EXECUTIVO);
        if (is_file(LOGS . 'email.log')) {
            file_put_contents(LOGS . 'email.log', '');
        }
    }

/**
 * Subscribing: at least one list, confirmed through the emailed link, the
 * switches, leaving one list from the link of an email and cancelling.
 *
 * @return void
 */
    public function testSubscriptionConfirmedChangedAndCancelled(): void {
        $this->get(self::HOST, '/subscrever');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('role="switch"', $this->body());
        $this->post(self::HOST, '/subscrever', ['subscriber__main' => ['email' => 'ana@exemplo.test', 'alerts' => '0', 'newsletter' => '0']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame(0, $this->_subscriberCount());

        $this->post(self::HOST, '/subscrever', ['subscriber__main' => ['email' => ' Ana@Exemplo.TEST ', 'alerts' => '1', 'newsletter' => '0']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $email = $this->_lastEmail();
        $this->assertSame('ana@exemplo.test', $email['to']);
        $this->assertStringContainsString('os alertas', $email['body']);
        $link = $this->linkInLastEmail('/subscrever/');
        $subscriber = $this->_subscriber('ana@exemplo.test');
        $this->assertNull($subscriber->confirmed_at);
        $this->assertSame([1, 0], [(int)$subscriber->alerts, (int)$subscriber->newsletter]);

        $this->get(self::HOST, $link);
        $this->assertStringContainsString('Confirme que quer receber os alertas', $this->body());
        $this->post(self::HOST, $link, ['confirm' => '1']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertNotNull($this->_subscriber('ana@exemplo.test')->confirmed_at);

        // The switches: both lists.
        $this->get(self::HOST, $link);
        $this->assertStringContainsString('name="subscriber__main[newsletter]"', $this->body());
        $this->post(self::HOST, $link, ['subscriber__main' => ['alerts' => '1', 'newsletter' => '1']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $subscriber = $this->_subscriber('ana@exemplo.test');
        $this->assertSame([1, 1], [(int)$subscriber->alerts, (int)$subscriber->newsletter]);

        // Subscribing again: a link to manage it, the choice kept.
        $this->post(self::HOST, '/subscrever', ['subscriber__main' => ['email' => 'ana@exemplo.test', 'alerts' => '1', 'newsletter' => '0']]);
        $this->assertSame([1, 1], [(int)$this->_subscriber('ana@exemplo.test')->alerts, (int)$this->_subscriber('ana@exemplo.test')->newsletter]);
        $this->get(self::HOST, $link);
        $this->assertSame(404, $this->statusCode());
        $link = $this->linkInLastEmail('/subscrever/');

        // Leaving the newsletter from the link at the end of an email.
        $this->get(self::HOST, $link . '?sair=newsletter');
        $this->assertStringContainsString('Deixar de receber a newsletter', $this->body());
        $this->post(self::HOST, $link, ['leave' => 'newsletter']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $subscriber = $this->_subscriber('ana@exemplo.test');
        $this->assertSame([1, 0], [(int)$subscriber->alerts, (int)$subscriber->newsletter]);

        // Leaving the last list deletes the subscription.
        $this->post(self::HOST, $link, ['leave' => 'alertas']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(0, $this->_subscriberCount());
    }

/**
 * An urgent notice goes once, as an alert, to the confirmed subscribers of
 * the alerts, only during the day; the weekly newsletter goes on Friday, once,
 * with the news of the week, to the subscribers of the newsletter.
 *
 * @return void
 */
    public function testAlertsAndWeeklyNewsletter(): void {
        $this->_confirmed('alertas@exemplo.test', 1, 0);
        $this->_confirmed('semanal@exemplo.test', 0, 1);
        $this->_confirmed('tudo@exemplo.test', 1, 1);
        $this->withTenant($this->_tenant, function (): void {
            TableRegistry::get('Notices.Notices')->save(['title' => 'Corte de estrada na Rua Direita', 'urgent' => 1]);
        });

        $friday = new DateTimeImmutable('next friday', new DateTimeZone('Europe/Lisbon'));
        $night = $friday->modify('-2 days 23:30');
        $this->assertSame(0, $this->_run($night));
        $this->assertSame(2, $this->_run($friday->modify('-2 days 10:00')));
        $emails = $this->sentEmails();
        $this->assertSame(['alertas@exemplo.test', 'tudo@exemplo.test'], array_column($emails, 'to'));
        $this->assertSame('Aviso urgente: Corte de estrada na Rua Direita', $emails[0]['subject']);
        $this->assertStringContainsString('/subscrever/', $emails[0]['body']);
        $this->assertStringContainsString('?sair=alertas', $emails[0]['body']);
        $this->assertSame(0, $this->_run($friday->modify('-2 days 10:05')));

        // The newsletter: news of the week, on Friday from 9h, once.
        $this->withTenant($this->_tenant, function (): void {
            TableRegistry::get('News.NewsItems')->save([
                'title' => 'Obras no largo da igreja',
                'slug' => 'obras-no-largo',
                'summary' => 'Começam na segunda-feira.',
                'body' => '<p>Começam na segunda-feira.</p>',
                'status' => 'published',
                'published_at' => gmdate('Y-m-d H:i:s', time() - 3600),
            ]);
        });
        $this->assertSame(0, $this->_run($friday->modify('08:30')));
        $this->assertSame(2, $this->_run($friday->modify('09:10')));
        $emails = array_slice($this->sentEmails(), 2);
        $this->assertSame(['semanal@exemplo.test', 'tudo@exemplo.test'], array_column($emails, 'to'));
        $this->assertStringStartsWith('Esta semana na freguesia', $emails[0]['subject']);
        $this->assertStringContainsString('Obras no largo da igreja', $emails[0]['body']);
        $this->assertStringContainsString('?sair=newsletter', $emails[0]['body']);
        $this->assertSame(0, $this->_run($friday->modify('09:15')));
        $this->assertCount(4, $this->sentEmails());
    }

/**
 * A message of the junta: written by staff, a test to the account, sent for
 * review; sent by the executivo to the subscribers of its list, in the audit
 * log; then it no longer changes.
 *
 * @return void
 */
    public function testMessageOfTheJunta(): void {
        $this->_confirmed('leitor@exemplo.test', 0, 1);
        $this->_confirmed('alertas@exemplo.test', 1, 0);
        $this->_login('balcao@novidades.example');
        $this->get(self::HOST, '/gestao/newsletter');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Recebem a newsletter', $this->body());

        $this->get(self::HOST, '/gestao/newsletter/nova');
        $this->post(self::HOST, '/gestao/newsletter/nova', ['message__main' => ['list' => 'newsletter', 'subject' => 'Festa da freguesia', 'body' => 'A festa é no sábado.', 'url' => 'https://exemplo.test/']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva o endereço de uma página deste site', $this->body());
        $this->post(self::HOST, '/gestao/newsletter/nova', ['message__main' => ['list' => 'newsletter', 'subject' => 'Festa da freguesia', 'body' => "A festa é no sábado.\n\nHá música.", 'url' => '/agenda']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $issue = $this->_issue('Festa da freguesia');
        $this->assertSame('draft', $issue->status);
        $path = '/gestao/newsletter/' . $issue->id;

        $this->get(self::HOST, $path);
        $this->assertStringContainsString('Há música.', $this->body());
        $this->assertStringContainsString('Enviar para revisão', $this->body());
        $this->post(self::HOST, $path . '/teste');
        $this->assertSame(303, $this->statusCode(), $this->body());
        $email = $this->_lastEmail();
        $this->assertSame('balcao@novidades.example', $email['to']);
        $this->assertStringContainsString('Este é um envio de teste', $email['body']);

        $this->post(self::HOST, $path . '/enviar');
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('pending', $this->_issue('Festa da freguesia')->status);

        $this->_login('presidente@novidades.example');
        $this->get(self::HOST, $path);
        $this->assertStringContainsString('Enviar a 1 inscrito', $this->body());
        $this->post(self::HOST, $path . '/enviar');
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('queued', $this->_issue('Festa da freguesia')->status);
        $this->assertTrue($this->withTenant($this->_tenant, fn () => TableRegistry::get('Audit.AuditLog')->exists(['AuditLog.action' => 'newsletter.message_sent', 'AuditLog.tenant_id' => (int)$this->_tenant->id])));

        $count = count($this->sentEmails());
        $this->assertSame(1, $this->_run(new DateTimeImmutable('2030-03-13 10:00:00', new DateTimeZone('UTC'))));
        $emails = $this->sentEmails();
        $this->assertCount($count + 1, $emails);
        $this->assertSame('leitor@exemplo.test', $emails[$count]['to']);
        $this->assertSame('Festa da freguesia', $emails[$count]['subject']);
        $issue = $this->_issue('Festa da freguesia');
        $this->assertSame(['sent', 1], [$issue->status, (int)$issue->recipients]);

        $this->get(self::HOST, $path . '/editar');
        $this->assertSame(405, $this->statusCode());
    }

/**
 * Without the feature: 404.
 *
 * @return void
 */
    public function testWithoutTheFeature(): void {
        $this->setFeatures($this->_tenant, ['newsletter' => false]);
        $this->get(self::HOST, '/subscrever');
        $this->assertSame(404, $this->statusCode());
        $this->_login('presidente@novidades.example');
        $this->get(self::HOST, '/gestao/newsletter');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The emails of the server and of this process (the scheduled job runs here).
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
 * Runs the scheduled job at a moment, in the freguesia.
 *
 * @param \DateTimeImmutable $now Moment.
 * @return int Emails sent.
 */
    private function _run(DateTimeImmutable $now): int {
        return $this->withTenant($this->_tenant, fn () => (new Mailings())->run($now));
    }

/**
 * A confirmed subscriber, confirmed a day ago.
 *
 * @param string $email Email.
 * @param int $alerts Receives the alerts.
 * @param int $newsletter Receives the newsletter.
 * @return void
 */
    private function _confirmed(string $email, int $alerts, int $newsletter): void {
        $this->withTenant($this->_tenant, function () use ($email, $alerts, $newsletter): void {
            TableRegistry::get('Newsletter.NewsletterSubscribers')->save([
                'email' => $email,
                'alerts' => $alerts,
                'newsletter' => $newsletter,
                'token_hash' => hash('sha256', $email),
                'confirmed_at' => gmdate('Y-m-d H:i:s', time() - 86400),
            ]);
        });
    }

/**
 * A subscriber by email.
 *
 * @param string $email Email.
 * @return \Nata\ORM\Entity
 */
    private function _subscriber(string $email): Entity {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Newsletter.NewsletterSubscribers')->find()->where(['NewsletterSubscribers.email' => $email])->first());
    }

/**
 * Number of subscribers.
 *
 * @return int
 */
    private function _subscriberCount(): int {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Newsletter.NewsletterSubscribers')->find()->count());
    }

/**
 * An issue by subject.
 *
 * @param string $subject Subject.
 * @return \Nata\ORM\Entity
 */
    private function _issue(string $subject): Entity {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Newsletter.NewsletterIssues')->find()->where(['NewsletterIssues.subject' => $subject])->first());
    }

/**
 * Logs in an account of the freguesia.
 *
 * @param string $email Email.
 * @return void
 */
    private function _login(string $email): void {
        $this->_cookies = [];
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), 'Login');
    }

/**
 * An active account of the freguesia with a role.
 *
 * @param string $email Email.
 * @param string $role Role.
 * @return void
 */
    private function _account(string $email, string $role): void {
        $this->withTenant($this->_tenant, function () use ($email, $role): void {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Conta de teste',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, $role, Actor::console(new ConsoleCommand()));
        });
    }

}
