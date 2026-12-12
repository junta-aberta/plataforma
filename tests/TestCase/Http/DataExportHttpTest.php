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
use App\Core\Portability\DataExports;
use App\Core\Scheduler\ScheduledJobs;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;
use ZipArchive;

/**
 * «Exportar dados» (/gestao/exportar): only the junta admin asks for it; the
 * export is prepared by scheduled_run, the admin gets an email, downloads the
 * ZIP and both steps are in the audit log.
 */
class DataExportHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'exportar.localhost';

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with a junta admin and a staff member.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('exportar');
        $this->setFeatures($this->_tenant, ['news' => true]);
        $this->withTenant($this->_tenant, function () {
            $actor = Actor::console(new ConsoleCommand());
            foreach (['admin@junta.example' => Roles::JUNTA_ADMIN, 'staff@junta.example' => Roles::STAFF] as $email => $role) {
                $account = TableRegistry::get('Auth.Users')->save([
                    'email' => $email,
                    'name' => ucfirst(strtok($email, '@')),
                    'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                    'active' => 1,
                ]);
                Roles::assign((int)$account->id, $role, $actor);
            }
            TableRegistry::get('News.NewsItems')->save(['title' => 'Limpeza das valetas', 'slug' => 'limpeza-das-valetas', 'body' => '<p>Esta semana.</p>', 'status' => 'published', 'published_at' => '2026-01-10 09:00:00']);
        });
    }

/**
 * A staff member cannot export, nor see the page in the menu.
 *
 * @return void
 */
    public function testOnlyTheJuntaAdmin(): void {
        $this->_login('staff@junta.example');
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('href="/gestao/exportar"', $this->body());
        $this->get(self::HOST, '/gestao/exportar');
        $this->assertSame(403, $this->statusCode());
        $this->post(self::HOST, '/gestao/exportar', ['tenant__data_export' => ['confirm' => '1']]);
        $this->assertSame(403, $this->statusCode());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Portability.DataExports')->find()->count()));
    }

/**
 * Ask, prepare, email, download: the ZIP has the data and the README.
 *
 * @return void
 */
    public function testExportFromTheManagement(): void {
        $this->assertArrayHasKey('portability.exports', ScheduledJobs::all());
        $this->_login('admin@junta.example');
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('href="/gestao/exportar"', $this->body());
        $this->get(self::HOST, '/gestao/exportar');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Preparar a exportação', $this->body());
        $this->assertStringContainsString('As denúncias do canal de denúncia e as suas mensagens', $this->body(), 'Without the permission, the page says what stays out.');

        $this->post(self::HOST, '/gestao/exportar', ['tenant__data_export' => ['confirm' => '1']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/gestao/exportar');
        $this->assertStringContainsString('A exportação está a ser preparada', $this->body());
        $this->assertStringContainsString('Em preparação', $this->body());
        // Asking again while one is being prepared does not queue another.
        $this->post(self::HOST, '/gestao/exportar', ['tenant__data_export' => ['confirm' => '1']]);
        $this->assertSame(1, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Portability.DataExports')->find()->count()));

        $summary = $this->withTenant($this->_tenant, fn () => DataExports::runPending());
        $this->assertStringContainsString('pronta', (string)$summary);
        $email = $this->_lastEmailOfTheJob();
        $this->assertSame('admin@junta.example', $email['to']);
        $this->assertSame('A exportação dos dados está pronta', $email['subject']);
        $this->assertStringContainsString('https://exportar.localhost/gestao/exportar', $email['body']);

        $export = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Portability.DataExports')->find()->first());
        $this->get(self::HOST, '/gestao/exportar');
        $this->assertStringContainsString('Pronta', $this->body());
        $this->assertStringContainsString('href="/gestao/exportar/' . $export->id . '/descarregar"', $this->body());

        $this->get(self::HOST, '/gestao/exportar/' . $export->id . '/descarregar');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('junta-aberta-exportar-', (string)$this->header('Content-Disposition'));
        $zipPath = TMP . 'download-' . bin2hex(random_bytes(4)) . '.zip';
        file_put_contents($zipPath, $this->body());
        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($zipPath));
            $this->assertNotFalse($zip->locateName('LEIA-ME.md'));
            $this->assertStringContainsString('Limpeza das valetas', (string)$zip->getFromName('dados/news_items.jsonl'));
            $this->assertStringNotContainsString('password_hash', (string)$zip->getFromName('dados/users.jsonl'));
            $zip->close();
        } finally {
            unlink($zipPath);
        }

        $audit = TableRegistry::get('Audit.AuditLog');
        foreach (['tenant.export_requested', 'tenant.export_downloaded'] as $action) {
            $this->assertTrue($audit->exists(['AuditLog.action' => $action, 'AuditLog.tenant_id' => (int)$this->_tenant->id]), $action);
        }

        // Another freguesia's export, or one that does not exist: 404.
        $this->get(self::HOST, '/gestao/exportar/' . ((int)$export->id + 1) . '/descarregar');
        $this->assertSame(404, $this->statusCode());

        // After the days it is kept, the file is deleted and cannot be downloaded.
        $purged = $this->withTenant($this->_tenant, fn () => DataExports::purge(time() + 8 * 86400));
        $this->assertSame(1, $purged);
        $this->get(self::HOST, '/gestao/exportar/' . $export->id . '/descarregar');
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/gestao/exportar');
        $this->assertStringContainsString('Apagada', $this->body());
    }

/**
 * The last email sent by a job run in this process (the scheduled_run of
 * the test), which logs to the log of the tests, not of the server.
 *
 * @return array{to: string, subject: string, body: string}
 */
    private function _lastEmailOfTheJob(): array {
        $entries = preg_split('/^==== .+ ====\R/m', (string)file_get_contents(LOGS . 'email.log'), -1, PREG_SPLIT_NO_EMPTY);
        $this->assertNotEmpty($entries, 'No email was sent.');
        $entry = (string)end($entries);
        preg_match('/^To: (.*)\R+Subject: (.*)\R/', $entry, $match);

        return ['to' => $match[1] ?? '', 'subject' => $match[2] ?? '', 'body' => $entry];
    }

/**
 * Signs in with a test account.
 *
 * @param string $email Email.
 * @return void
 */
    private function _login(string $email): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

}
