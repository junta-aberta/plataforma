<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Features\Features;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;
use Whistleblowing\Service\Reports;

/**
 * The reporting channel through real requests: an anonymous report, its
 * codes shown once, followed with them (a wrong key refused), a message to
 * the junta; a named one with its emails (never the content); the handling
 * (audit of each opening, a message, the result required to conclude); only
 * with the permission; another freguesia's report out of reach; a report
 * recorded by the junta; what is deleted after five years.
 */
class WhistleblowingHttpTest extends HttpTestCase {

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
    private const HOST = 'denuncia.localhost';

/**
 * Host of the other freguesia.
 *
 * @var string
 */
    private const OTHER_HOST = 'outra-denuncia.localhost';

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
 * Two freguesias with the feature, each with a handler (administrator with
 * the permission) and an administrator without it.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('denuncia', ['domain' => self::HOST]);
        $this->_otherTenant = $this->createTenant('outra-denuncia', ['domain' => self::OTHER_HOST]);
        foreach ([$this->_tenant, $this->_otherTenant] as $tenant) {
            $this->setFeatures($tenant, ['whistleblowing' => true, 'issues' => true]);
            $this->_account($tenant, 'tratamento@denuncia.example', true);
            $this->_account($tenant, 'admin@denuncia.example', false);
        }
        if (is_file(LOGS . 'email.log')) {
            file_put_contents(LOGS . 'email.log', '');
        }
    }

/**
 * Anonymous: the codes once, the follow-up with them, a message to the
 * junta (the handler is told, without the content).
 *
 * @return void
 */
    public function testAnonymousReportAndFollowUp(): void {
        $this->get(self::HOST, '/denuncias');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Lei n.º 93/2021', $this->body());
        $this->post(self::HOST, '/denuncias', ['report__submit' => ['category' => 'procurement', 'description' => 'Ajuste direto repetido ao mesmo fornecedor.', 'anonymous' => '1', 'name' => 'Não guardar']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/denuncias/enviada', (string)$this->location());
        $this->get(self::HOST, '/denuncias/enviada');
        [$reference, $key] = $this->_codes($this->body());
        $this->get(self::HOST, '/denuncias/enviada');
        $this->assertStringNotContainsString($key, $this->body(), 'Shown once.');

        $report = $this->_report();
        $this->assertNull($report->name, 'Anonymous: the name is not kept.');
        $this->assertNotSame($key, (string)$report->access_hash);
        $email = $this->_lastEmail();
        $this->assertSame('tratamento@denuncia.example', $email['to'], 'Only the handler, not the administrator without the permission.');
        $this->assertStringNotContainsString('Ajuste direto', $email['body']);
        $this->assertCount(1, $this->sentEmails());

        $this->get(self::HOST, '/denuncias/acompanhar');
        $this->post(self::HOST, '/denuncias/acompanhar', ['report__access' => ['reference' => $reference, 'key' => 'AAAA-BBBB-CCCC-DDDD']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('A referência ou a chave não estão certas.', $this->body());
        $this->post(self::HOST, '/denuncias/acompanhar', ['report__access' => ['reference' => strtolower($reference), 'key' => str_replace('-', ' ', strtolower($key))]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/denuncias/acompanhar');
        $this->assertStringContainsString('Recebida', $this->body());
        $this->assertStringContainsString('Contratação pública', $this->body());

        $this->post(self::HOST, '/denuncias/acompanhar', ['report__message' => ['body' => 'Os contratos estão no portal BASE.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/denuncias/acompanhar');
        $this->assertStringContainsString('Os contratos estão no portal BASE.', $this->body());
        $this->assertStringContainsString('nova mensagem na denúncia ' . $reference, $this->_lastEmail()['body']);
        $this->assertStringNotContainsString('portal BASE', $this->_lastEmail()['body']);

        $this->post(self::HOST, '/denuncias/acompanhar', ['leave' => '1']);
        $this->get(self::HOST, '/denuncias/acompanhar');
        $this->assertStringNotContainsString('Os contratos estão no portal BASE.', $this->body());
    }

/**
 * Named, with an email: received, then the junta's message and the result
 * (the emails never carry the content); each opening in the audit log.
 *
 * @return void
 */
    public function testNamedReportAndHandling(): void {
        $this->get(self::HOST, '/denuncias');
        $this->post(self::HOST, '/denuncias', ['report__submit' => ['category' => 'money', 'description' => 'Uso da carrinha da junta em serviço particular.', 'anonymous' => '0', 'email' => 'rui@exemplo.test']]);
        $this->assertSame(200, $this->statusCode(), 'A name is needed when not anonymous.');
        $this->post(self::HOST, '/denuncias', ['report__submit' => ['category' => 'money', 'description' => 'Uso da carrinha da junta em serviço particular.', 'anonymous' => '0', 'name' => 'Rui Exemplo', 'email' => 'rui@exemplo.test']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/denuncias/enviada');
        [$reference, $key] = $this->_codes($this->body());
        $received = array_values(array_filter($this->sentEmails(), fn (array $email): bool => $email['to'] === 'rui@exemplo.test'));
        $this->assertCount(1, $received);
        $this->assertSame('Recebemos a sua denúncia', $received[0]['subject']);
        $this->assertStringContainsString($reference, $received[0]['body']);
        $this->assertStringNotContainsString($key, $received[0]['body']);
        $this->assertStringNotContainsString('carrinha', $received[0]['body']);

        $report = $this->_report();
        $this->_login(self::HOST, 'tratamento@denuncia.example');
        $this->get(self::HOST, '/gestao/denuncias');
        $this->assertStringContainsString($reference, $this->body());
        $this->assertStringNotContainsString('carrinha', $this->body(), 'Not in the list.');
        $this->get(self::HOST, '/gestao/denuncias/' . $report->id);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('carrinha', $this->body());
        $this->assertStringContainsString('Rui Exemplo', $this->body());
        $this->assertSame(1, TableRegistry::get('Audit.AuditLog')->find()->where(['AuditLog.action' => 'whistleblowing.viewed', 'AuditLog.tenant_id' => (int)$this->_tenant->id])->count());

        $this->post(self::HOST, '/gestao/denuncias/' . $report->id, ['report__message' => ['body' => 'Em que dias viu a carrinha?']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(Reports::IN_PROGRESS, (string)$this->_report()->status);
        $this->assertSame('Novidades na sua denúncia ' . $reference, $this->_lastEmail()['subject']);
        $this->assertStringNotContainsString('carrinha', $this->_lastEmail()['body']);

        $this->post(self::HOST, '/gestao/denuncias/' . $report->id, ['report__update' => ['status' => 'closed', 'measures' => '', 'result' => '']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva o resultado da análise', $this->body());
        $this->post(self::HOST, '/gestao/denuncias/' . $report->id, ['report__update' => ['status' => 'closed', 'measures' => 'Registo de uso da carrinha.', 'result' => 'Confirmado; aberto processo disciplinar.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $closed = $this->_report();
        $this->assertSame(Reports::CLOSED, (string)$closed->status);
        $this->assertNotNull($closed->closed_at);
        $this->assertNotNull($closed->measures_at);

        $this->_cookies = [];
        $this->get(self::HOST, '/denuncias/acompanhar');
        $this->post(self::HOST, '/denuncias/acompanhar', ['report__access' => ['reference' => $reference, 'key' => $key]]);
        $this->get(self::HOST, '/denuncias/acompanhar');
        $this->assertStringContainsString('Confirmado; aberto processo disciplinar.', $this->body());
        $this->assertStringContainsString('Em que dias viu a carrinha?', $this->body());
    }

/**
 * Only with the permission (not even the administrator of the junta);
 * another freguesia's report out of reach; 404 with the feature off.
 *
 * @return void
 */
    public function testPermissionIsolationAndFeature(): void {
        $id = (int)$this->withTenant($this->_tenant, fn () => (new Reports())->submit(['category' => 'other', 'description' => 'Texto confidencial.', 'anonymous' => '1'])['report']->id);
        $this->_login(self::HOST, 'admin@denuncia.example');
        $this->get(self::HOST, '/gestao/denuncias');
        $this->assertSame(403, $this->statusCode());
        $this->get(self::HOST, '/gestao/denuncias/' . $id);
        $this->assertSame(403, $this->statusCode());
        $this->assertStringNotContainsString('Texto confidencial.', $this->body());

        $this->_login(self::OTHER_HOST, 'tratamento@denuncia.example');
        $this->get(self::OTHER_HOST, '/gestao/denuncias/' . $id);
        $this->assertSame(404, $this->statusCode());

        $this->setFeatures($this->_otherTenant, ['whistleblowing' => false]);
        $this->get(self::OTHER_HOST, '/denuncias');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * A report made by phone, recorded by the junta (the codes shown once, to
 * give to whoever reported); what is deleted after five years.
 *
 * @return void
 */
    public function testRecordedAndPurge(): void {
        $this->_login(self::HOST, 'tratamento@denuncia.example');
        $this->get(self::HOST, '/gestao/denuncias/nova');
        $this->assertSame(200, $this->statusCode());
        $this->post(self::HOST, '/gestao/denuncias/nova', ['report__submit' => ['channel' => 'phone', 'received_on' => '2026-12-01', 'category' => 'environment', 'description' => 'Descargas no ribeiro, transcrição aprovada.', 'anonymous' => '1']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, (string)parse_url((string)$this->location(), PHP_URL_PATH));
        [$reference] = $this->_codes($this->body());
        $report = $this->_report();
        $this->assertSame($reference, (string)$report->reference);
        $this->assertSame('phone', (string)$report->channel);
        $this->get(self::HOST, '/gestao/denuncias/' . $report->id);
        $this->assertStringNotContainsString('class="whistleblowing-code"', $this->body(), 'Shown once.');

        $now = new DateTimeImmutable('2033-01-10 10:00:00', new DateTimeZone('UTC'));
        $this->withTenant($this->_tenant, function (): void {
            $table = TableRegistry::get('Whistleblowing.WhistleblowingReports');
            $base = ['access_hash' => str_repeat('0', 64), 'category' => 'other', 'description' => 'Antiga.', 'status' => 'closed', 'received_at' => '2027-01-01 10:00:00', 'result' => 'Arquivada.'];
            $table->save(['reference' => 'OLDONE22', 'closed_at' => '2027-12-01 10:00:00'] + $base);
            $table->save(['reference' => 'OLDHOLD2', 'closed_at' => '2027-12-01 10:00:00', 'legal_hold' => 1] + $base);
            $table->save(['reference' => 'RECENT22', 'closed_at' => '2029-01-01 10:00:00'] + $base);
        });
        $this->assertSame(1, $this->withTenant($this->_tenant, fn (): int => (new Reports())->purge($now)));
        $this->assertSame(0, $this->withTenant($this->_tenant, fn (): int => TableRegistry::get('Whistleblowing.WhistleblowingReports')->find()->andWhere(['WhistleblowingReports.reference' => 'OLDONE22'])->count()));
    }

/**
 * The reference and the key on a page.
 *
 * @param string $body Page.
 * @return array{0: string, 1: string}
 */
    private function _codes(string $body): array {
        preg_match_all('/class="[^"]*whistleblowing-code[^"]*">([A-Z0-9-]+)</', $body, $matches);
        $this->assertCount(2, $matches[1], 'The reference and the key.');

        return [$matches[1][0], $matches[1][1]];
    }

/**
 * The last report of the freguesia.
 *
 * @return \Nata\ORM\Entity
 */
    private function _report() {
        $report = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Whistleblowing.WhistleblowingReports')->find()->order(['WhistleblowingReports.id' => 'DESC'])->first());
        $this->assertNotNull($report);

        return $report;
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
 * Logs in.
 *
 * @param string $host Host.
 * @param string $email Account.
 * @return void
 */
    private function _login(string $host, string $email): void {
        $this->_cookies = [];
        $this->get($host, '/entrar');
        $this->post($host, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), 'Login on ' . $host);
    }

/**
 * Creates an administrator of the junta, with or without the permission to
 * handle the reports.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param string $email Email.
 * @param bool $handler With the permission.
 * @return void
 */
    private function _account(Tenant $tenant, string $email, bool $handler): void {
        $this->withTenant($tenant, function () use ($email, $handler): void {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Conta de teste',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            $actor = Actor::console(new ConsoleCommand());
            Roles::assign((int)$account->id, Roles::JUNTA_ADMIN, $actor);
            if ($handler) {
                Permissions::grant((int)$account->id, Reports::PERMISSION[0], Reports::PERMISSION[1], $actor);
            }
        });
    }

}
