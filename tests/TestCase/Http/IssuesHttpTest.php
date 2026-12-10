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
use App\Core\Files\FileStorage;
use App\Core\Inbox\Inbox;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Issues through real requests: reported without an account, step by step
 * (with a photo and the location), confirmed through the emailed link, followed by the junta,
 * and the answer seen by the reporter.
 */
class IssuesHttpTest extends HttpTestCase {

    use ReportsIssues;

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'ocorrencias.localhost';

/**
 * Field prefix of the report form.
 *
 * @var string
 */
    private const FORM = 'issue__report';

/**
 * Password of the staff account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * A valid 1x1 PNG.
 *
 * @var string
 */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the issues feature, an email for the junta and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('ocorrencias', ['email' => 'geral@ocorrencias.example']);
        $this->setFeatures($this->_tenant, ['issues' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@ocorrencias.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * The whole life of an issue.
 *
 * @return void
 */
    public function testReportConfirmFollowAndAnswer(): void {
        $this->get(self::HOST, '/ocorrencias/nova');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Passo 1 de 4: Onde é?', $this->body());
        $this->assertStringContainsString('data-geolocation', $this->body());

        $this->_fillIssueSteps(self::HOST, $this->_report());
        $body = $this->body();
        $this->assertStringContainsString('Passo 4 de 4: Rever e enviar', $body);
        $this->assertStringContainsString('enctype="multipart/form-data"', $body);
        $this->assertMatchesRegularExpression('/<form[^>]*class="[^"]*\bform-ajax\b/', $body, 'Sent by nata.form.js (multipart only without JavaScript).');
        foreach (['Avenida Central, 10', 'Em frente à farmácia', 'Local marcado', 'Buraco grande no meio da estrada.', 'Ana@Exemplo.test', 'href="/ocorrencias/nova/problema?rever=1"'] as $text) {
            $this->assertStringContainsString($text, $body);
        }
        $this->postMultipart(self::HOST, '/ocorrencias/nova/rever', [self::FORM => ['confirm' => '1']], [
            'photos' => [['name' => 'buraco.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]],
        ]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/ocorrencias/enviada', (string)$this->location());

        $issue = $this->_issue();
        $this->assertNull($issue->confirmed_at);
        $this->assertSame(1, (int)$issue->number);
        $this->assertSame('ana@exemplo.test', $issue->reporter_email);
        $this->assertSame('41.444400', (string)$issue->latitude);
        $this->assertSame(12, (int)$issue->location_accuracy);
        $photos = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Issues.IssuePhotos')->filesOf((int)$issue->id));
        $this->assertCount(1, $photos);

        // Not confirmed: the junta does not see it, and only the reporter got an email.
        $this->assertCount(1, $this->sentEmails());
        $this->assertSame('ana@exemplo.test', $this->sentEmails()[0]['to']);
        $followPath = $this->linkInLastEmail('/ocorrencias/acompanhar/');
        $this->_login();
        $this->get(self::HOST, '/gestao/pedidos');
        $this->assertStringNotContainsString('Ocorrência n.º 1', $this->body());
        $this->get(self::HOST, '/gestao/ocorrencias/' . $issue->id);
        $this->assertSame(404, $this->statusCode());

        // The reporter confirms (a POST: a GET of the link never confirms).
        $this->get(self::HOST, $followPath);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Confirmar a ocorrência', $this->body());
        $this->assertNull($this->_issue()->confirmed_at);
        $this->post(self::HOST, $followPath, ['confirm' => '1']);
        $this->assertSame(303, $this->statusCode());
        $this->assertNotNull($this->_issue()->confirmed_at);
        $this->assertSame('new', $this->_inboxItem()->status);
        $emails = $this->sentEmails();
        $this->assertSame('geral@ocorrencias.example', end($emails)['to']);
        $this->assertStringContainsString('Nova ocorrência n.º 1', end($emails)['subject']);

        // The junta sees it, with the photo (only for the management roles).
        $this->get(self::HOST, '/gestao/pedidos');
        $this->assertStringContainsString('Avenida Central', $this->body());
        $this->assertStringContainsString('href="/gestao/ocorrencias/' . $issue->id . '"', $this->body());
        $this->get(self::HOST, '/gestao/ocorrencias');
        $this->assertStringEndsWith('/gestao/pedidos?tipo=ocorrencias', (string)$this->location());
        $this->get(self::HOST, '/gestao/ocorrencias/' . $issue->id);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('/ficheiros/' . $photos[0]->uuid, $this->body());
        $this->assertStringContainsString('openstreetmap.org/?mlat=41.444400&amp;mlon=-8.296200', $this->body());
        $this->get(self::HOST, '/ficheiros/' . $photos[0]->uuid);
        $this->assertSame(200, $this->statusCode());

        $this->post(self::HOST, '/gestao/ocorrencias/' . $issue->id, ['inbox__note' => ['body' => 'Equipa da manhã.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->post(self::HOST, '/gestao/ocorrencias/' . $issue->id, ['inbox__message' => ['body' => 'O buraco foi tapado.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $emails = $this->sentEmails();
        $this->assertSame('ana@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('O buraco foi tapado.', end($emails)['body']);
        $this->post(self::HOST, '/gestao/pedidos/' . $this->_inboxItem()->id . '/concluir');
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('done', $this->_inboxItem()->status);
        $this->assertNotNull($this->_inboxItem()->closed_at);
        $emails = $this->sentEmails();
        $this->assertStringContainsString('Concluído', end($emails)['subject']);
        $this->get(self::HOST, '/gestao/ocorrencias/' . $issue->id);
        $this->assertStringContainsString('Equipa da manhã.', $this->body());
        $this->assertStringContainsString('Enviou uma mensagem ao freguês', $this->body());
        $this->assertStringContainsString('Mudou o estado para «Concluído»', $this->body());

        // The reporter sees the answer, never the internal notes; nobody else gets the photo.
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, $followPath);
        $this->assertStringContainsString('Concluído', $this->body());
        $this->assertStringContainsString('O buraco foi tapado.', $this->body());
        $this->assertStringNotContainsString('Equipa da manhã.', $this->body());
        $this->get(self::HOST, '/ficheiros/' . $photos[0]->uuid);
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The steps: none is skipped, a step sent with nothing chosen stays with the
 * error, "Alterar" goes back to the review, and the draft waits in the
 * session until it is sent.
 *
 * @return void
 */
    public function testStepsInOrder(): void {
        $this->get(self::HOST, '/ocorrencias/nova/rever');
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('/ocorrencias/nova', (string)$this->location());
        $this->get(self::HOST, '/ocorrencias/nova/outro');
        $this->assertSame(404, $this->statusCode());

        $this->get(self::HOST, '/ocorrencias/nova');
        $this->assertStringContainsString('aria-current="step"', $this->body());
        $this->post(self::HOST, '/ocorrencias/nova', [self::FORM => $this->_report()]);
        $this->assertStringEndsWith('/ocorrencias/nova/problema', (string)$this->location());
        $this->get(self::HOST, '/ocorrencias/nova/contacto');
        $this->assertStringEndsWith('/ocorrencias/nova/problema', (string)$this->location(), 'The problem first.');

        $this->get(self::HOST, '/ocorrencias/nova/problema');
        $this->assertStringContainsString('Passo 2 de 4: O que se passa?', $this->body());
        $this->assertStringContainsString('(preenchido)', $this->body());
        $this->post(self::HOST, '/ocorrencias/nova/problema', [self::FORM => ['category' => ''] + $this->_report()]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('aria-invalid="true"', $this->body());

        $this->_fillIssueSteps(self::HOST, $this->_report());
        $this->get(self::HOST, '/ocorrencias/nova/problema?rever=1');
        $this->assertStringContainsString('Guardar e voltar a rever', $this->body());
        $this->post(self::HOST, '/ocorrencias/nova/problema?rever=1', [self::FORM => ['description' => 'Afinal são dois buracos.'] + $this->_report()]);
        $this->assertStringEndsWith('/ocorrencias/nova/rever', (string)$this->location());
        $this->get(self::HOST, '/ocorrencias/nova/rever');
        $this->assertStringContainsString('Afinal são dois buracos.', $this->body());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Issues.Issues')->find()->count()), 'Nothing saved before the review.');

        $this->postMultipart(self::HOST, '/ocorrencias/nova/rever', [self::FORM => ['confirm' => '1']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('Afinal são dois buracos.', (string)$this->_issue()->description);
        $this->get(self::HOST, '/ocorrencias/nova/rever');
        $this->assertStringEndsWith('/ocorrencias/nova', (string)$this->location(), 'The draft went with the report.');
    }

/**
 * A logged-in user has no contacts step: the account's name and email go
 * with the report, which is confirmed at once.
 *
 * @return void
 */
    public function testAccountEmailIsConfirmedAtOnce(): void {
        $this->_login();
        $this->get(self::HOST, '/ocorrencias/nova');
        $this->assertStringContainsString('Passo 1 de 3', $this->body());
        $this->_fillIssueSteps(self::HOST, $this->_report());
        $this->assertStringContainsString('Passo 3 de 3', $this->body());
        $this->assertStringContainsString('staff@ocorrencias.example', $this->body());
        $this->assertStringNotContainsString('Ana@Exemplo.test', $this->body());
        $this->postMultipart(self::HOST, '/ocorrencias/nova/rever', [self::FORM => ['confirm' => '1']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringContainsString('/ocorrencias/acompanhar/', (string)$this->location());
        $this->assertSame('staff@ocorrencias.example', $this->_issue()->reporter_email);
        $this->assertNotNull($this->_issue()->confirmed_at);
        $this->assertSame('new', $this->_inboxItem()->status);
    }

/**
 * A file that is not an image is refused and nothing is saved; the review
 * comes back with the answers.
 *
 * @return void
 */
    public function testRefusesFilesThatAreNotImages(): void {
        $this->_sendIssue(self::HOST, $this->_report(), [
            'photos' => [['name' => 'foto.jpg', 'type' => 'image/jpeg', 'content' => '<?php echo 1;']],
        ]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Só são aceites ficheiros JPG, PNG ou WebP.', $this->body());
        $this->assertStringContainsString('Avenida Central', $this->body());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Issues.Issues')->find()->count()));
        $this->assertSame([], $this->sentEmails());
    }

/**
 * Photos sent by the uploader, without an account (a public page): they wait
 * in the tenant's private uploads store and go with the issue; the files sent
 * per IP are limited (LimitUploads), and the ones never used are deleted by
 * the retention job.
 *
 * @return void
 */
    public function testPhotosSentByTheUploader(): void {
        // Sent as nata.form.js does: a step answers with Nata-Location, a
        // refusal comes back as JSON, with the error on the field.
        $this->get(self::HOST, '/ocorrencias/nova');
        $this->postAjax(self::HOST, '/ocorrencias/nova', [self::FORM => $this->_report()]);
        $this->assertSame(201, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/ocorrencias/nova/problema', (string)$this->header('Nata-Location'));
        $this->get(self::HOST, '/ocorrencias/nova/problema');
        $this->postAjax(self::HOST, '/ocorrencias/nova/problema', [self::FORM => ['category' => ''] + $this->_report()]);
        $this->assertSame(200, $this->statusCode(), $this->body());
        $this->assertStringStartsWith('application/json', (string)$this->header('Content-Type'));
        $state = json_decode($this->body(), true);
        $this->assertFalse($state['form']['isValid']);
        $this->assertNotEmpty($state['form']['elements'][self::FORM . '-category']['error']);

        $this->_fillIssueSteps(self::HOST, $this->_report());
        $this->assertMatchesRegularExpression('/class="[^"]*\bform-file-uploader\b/', $this->body());
        $first = $this->uploadToField(self::HOST, self::FORM . '-photos', ['name' => 'buraco.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]);
        $second = $this->uploadToField(self::HOST, self::FORM . '-photos', ['name' => 'passeio.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG) . "\0"]);
        $this->assertSame('uploads_' . $this->_tenant->id, $first['store']);
        $this->postAjax(self::HOST, '/ocorrencias/nova/rever', [self::FORM => ['confirm' => '1', 'photos' => [$first, $second]]]);
        $this->assertSame(201, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/ocorrencias/enviada', (string)$this->header('Nata-Location'));
        $issue = $this->_issue();
        $photos = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Issues.IssuePhotos')->filesOf((int)$issue->id));
        $this->assertSame(['buraco.png', 'passeio.png'], array_map(fn ($file) => (string)$file->name, $photos));
        foreach ([$first, $second] as $posted) {
            $this->assertFileDoesNotExist(FileStorage::privateDir() . $this->_tenant->id . DS . str_replace('/', DS, $posted['path']), 'Taken out of uploads/tmp/.');
        }

        // An abandoned upload is deleted by the retention job (the folder
        // first emptied of what earlier runs, with the same tenant id, left).
        $this->withTenant($this->_tenant, fn () => FileStorage::purgeUploads(0));
        $this->_fillIssueSteps(self::HOST, $this->_report());
        $abandoned = $this->uploadToField(self::HOST, self::FORM . '-photos', ['name' => 'esquecida.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG) . "\1"]);
        $abandonedPath = FileStorage::privateDir() . $this->_tenant->id . DS . str_replace('/', DS, $abandoned['path']);
        $this->assertFileExists($abandonedPath);
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => FileStorage::purgeUploads(3600)), 'A recent upload stays.');
        touch($abandonedPath, time() - 7200);
        $this->assertSame(1, $this->withTenant($this->_tenant, fn () => FileStorage::purgeUploads(3600)));
        $this->assertFileDoesNotExist($abandonedPath);

        // Files per IP and per hour: the three above were the limit.
        $this->configureServer(['Files.uploadsPerIpPerHour' => 3]);
        $this->get(self::HOST, '/ocorrencias/nova/rever');
        $this->assertSame(1, preg_match('/data-upload-token="([^"]+)"/', $this->body(), $token));
        $this->_request('POST', self::HOST, '/upload/presigned-form-upload-url', (string)json_encode([
            'name' => 'outra.png',
            'mime' => 'image/png',
            'size' => 10,
            'extension' => '.png',
            'sha256' => hash('sha256', 'outra'),
            'token' => html_entity_decode($token[1], ENT_QUOTES | ENT_HTML5),
        ]), ['Content-Type' => 'application/json', 'X-CSRF-Token' => $this->csrfToken()]);
        $this->assertSame(429, $this->statusCode());
        $this->assertStringContainsString('Enviou demasiados ficheiros', $this->body());
    }

/**
 * Reports per IP are limited.
 *
 * @return void
 */
    public function testLimitPerIp(): void {
        $this->configureServer(['Issues.limitPerIp' => ['count' => 1, 'seconds' => 3600]]);
        $this->_sendIssue(self::HOST, $this->_report());
        $this->assertSame(303, $this->statusCode());
        $this->_sendIssue(self::HOST, $this->_report());
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Demasiadas ocorrências', $this->body());
    }

/**
 * Fields of a report.
 *
 * @return array<string, string>
 */
    private function _report(): array {
        return [
            'category' => 'roads',
            'description' => 'Buraco grande no meio da estrada.',
            'address' => 'Avenida Central, 10',
            'landmark' => 'Em frente à farmácia',
            'latitude' => '41.4444',
            'longitude' => '-8.2962',
            'location_accuracy' => '12.4',
            'reporter_name' => 'Ana',
            'reporter_email' => ' Ana@Exemplo.test ',
        ];
    }

/**
 * Logs in as the staff account.
 *
 * @return void
 */
    private function _login(): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@ocorrencias.example', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

/**
 * The (only) issue of the test tenant.
 *
 * @return \Nata\ORM\Entity
 */
    private function _issue(): Entity {
        $issue = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Issues.Issues')->find()->first());
        $this->assertNotNull($issue);

        return $issue;
    }

/**
 * The inbox's row of the (only) issue.
 *
 * @return \Nata\ORM\Entity
 */
    private function _inboxItem(): Entity {
        $issueId = (int)$this->_issue()->id;
        $item = $this->withTenant($this->_tenant, fn () => Inbox::forSource('issues', $issueId));
        $this->assertNotNull($item);

        return $item;
    }

}
