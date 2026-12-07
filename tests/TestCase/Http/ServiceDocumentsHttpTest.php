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
use App\Core\Files\FileStorage;
use App\Core\Inbox\Inbox;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantContext;
use Domain\Services\Service\DocumentPdf;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Services that issue a numbered document (the atestados) through real
 * requests: made in the management area, asked by a fregues, issued only with
 * the signatory, the checks at the counter and a text whose placeholders are
 * questions of the service; the request is then done, the fregues downloads
 * the PDF and anyone verifies the code. Sensitive data needs the permission.
 */
class ServiceDocumentsHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'documentos.localhost';

/**
 * Password of every test account.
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
 * Accounts of the test: email => entity.
 *
 * @var array<string, \Nata\ORM\Entity>
 */
    private array $_accounts = [];

/**
 * Tenant with the services; two fregueses, a staff member without the
 * permission and a junta admin with it.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('documentos', ['email' => 'geral@documentos.example', 'concelho' => 'Exemplo']);
        $this->setFeatures($this->_tenant, ['services' => true]);
        $this->withTenant($this->_tenant, function () {
            $actor = Actor::console(new ConsoleCommand());
            foreach ([
                'ana@exemplo.test' => Roles::FREGUES,
                'rui@exemplo.test' => Roles::FREGUES,
                'staff@documentos.example' => Roles::STAFF,
                'admin@documentos.example' => Roles::JUNTA_ADMIN,
            ] as $email => $role) {
                $account = TableRegistry::get('Auth.Users')->save([
                    'email' => $email,
                    'name' => ucfirst(strtok($email, '@')) . ' Exemplo',
                    'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                    'active' => 1,
                ]);
                Roles::assign((int)$account->id, $role, $actor);
                $this->_accounts[$email] = $account;
            }
            Permissions::grant((int)$this->_accounts['admin@documentos.example']->id, 'services', 'restricted', $actor);
        });
    }

/**
 * An atestado made in the management area: asked, issued, downloaded and
 * verified.
 *
 * @return void
 */
    public function testAtestadoIssuedDownloadedAndVerified(): void {
        $this->_login('admin@documentos.example');
        $this->get(self::HOST, '/gestao/servicos/novo');
        $this->post(self::HOST, '/gestao/servicos/novo', ['service__main' => $this->_serviceFields(['identity_check' => 'none'])]);
        $this->assertStringContainsString('Um serviço que emite documento exige conta de freguês', $this->body());
        $this->post(self::HOST, '/gestao/servicos/novo', ['service__main' => $this->_serviceFields()]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $service = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.Services')->find()->first());
        $this->assertSame('atestado-de-residencia', $service->slug);
        $this->_addField($service, 'NIF', 'tax_number');
        $this->_addField($service, 'Morada', 'address');
        $this->get(self::HOST, '/gestao/servicos/' . $service->id);
        $this->assertStringNotContainsString('que não é uma pergunta', $this->body());
        $this->_logout();

        $requestId = $this->_apply($service, ['field_nif' => '123456789', 'field_morada' => 'Rua de Exemplo, 1']);

        // Sensitive data: a management role is not enough.
        $this->_login('staff@documentos.example');
        $this->get(self::HOST, '/gestao/servicos/pedidos/' . $requestId);
        $this->assertSame(403, $this->statusCode());
        $this->post(self::HOST, '/gestao/servicos/pedidos/' . $requestId . '/emitir');
        $this->assertSame(403, $this->statusCode());
        $this->_logout();

        // No signatory and no identity check yet: nothing is issued, nor done by hand.
        $this->_login('admin@documentos.example');
        $path = '/gestao/servicos/pedidos/' . $requestId;
        $this->get(self::HOST, $path);
        $this->assertStringContainsString('ainda não definiu quem assina', $this->body());
        $this->assertStringContainsString('<p class="inbox-next-step-progress">0 de 1</p>', $this->body());
        $this->assertStringContainsString('disabled aria-describedby="request-issue-help">Emitir atestado</button>', $this->body());
        $this->assertStringContainsString('Registe as verificações ao balcão para poder emitir o atestado.', $this->body());
        $this->post(self::HOST, $path . '/emitir');
        $this->assertSame(303, $this->statusCode());
        $this->assertNull($this->_document($requestId));
        $this->post(self::HOST, $path, ['inbox__update' => ['status' => 'done', 'assignee_id' => '', 'due_on' => '', 'external_reference' => '']]);
        $this->assertStringContainsString('Antes de concluir, emita o atestado de residência', $this->body());
        $this->post(self::HOST, $path . '/concluir');
        $this->assertSame('new', $this->withTenant($this->_tenant, fn () => Inbox::forSource('services', $requestId))->status);

        $this->get(self::HOST, '/gestao/servicos/assinatura');
        $this->postMultipart(self::HOST, '/gestao/servicos/assinatura', ['signature__main' => ['signatory_name' => 'Maria Exemplo', 'signatory_role' => '']], [
            'signature' => [['name' => 'assinatura.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]],
        ]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->post(self::HOST, $path . '/identidade');

        // A check registered by mistake is undone (and registered again); the history keeps both.
        $this->post(self::HOST, $path . '/identidade/anular');
        $this->assertSame(303, $this->statusCode());
        $this->assertNull($this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.id' => $requestId])->first())->identity_checked_at);
        $this->post(self::HOST, $path . '/identidade');

        $this->get(self::HOST, $path);
        $this->assertStringContainsString('<button type="submit" class="button button-block">Emitir atestado</button>', $this->body());
        $this->assertStringContainsString('Anulou o registo da identidade do freguês', $this->body());
        $emailsBefore = count($this->sentEmails());
        $this->post(self::HOST, $path . '/emitir');
        $this->assertSame(303, $this->statusCode(), $this->body());
        // Issuing does not close the request nor tell the fregues: concluding does.
        $this->assertSame('new', $this->withTenant($this->_tenant, fn () => Inbox::forSource('services', $requestId))->status);
        $this->assertCount($emailsBefore, $this->sentEmails());
        $this->post(self::HOST, $path . '/identidade/anular');
        $this->assertNotNull($this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.id' => $requestId])->first())->identity_checked_at);
        $this->get(self::HOST, $path);
        $this->assertStringContainsString('Concluir pedido</button>', $this->body());
        $this->assertStringContainsString('Emitiu o atestado de residência n.º 1/' . gmdate('Y'), $this->body());
        $this->post(self::HOST, $path . '/concluir');
        $this->assertSame(303, $this->statusCode(), $this->body());
        $document = $this->_document($requestId);
        $this->assertNotNull($document);
        $this->assertSame(1, (int)$document->number);
        $this->assertSame((int)gmdate('Y'), (int)$document->year);
        $this->assertSame('Atestado de residência', $document->title);
        $this->assertSame('Ana Exemplo', $document->holder_name);
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{12}$/', (string)$document->verification_code);
        $pdfFile = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$document->file_id])->first());
        $this->assertStringStartsWith('%PDF', (string)file_get_contents(FileStorage::absolutePath($pdfFile)));
        [$paragraphs, $html] = $this->withTenant($this->_tenant, function () use ($document, $requestId) {
            $request = TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.id' => $requestId])->first();
            $service = TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$request->service_id])->first();
            $paragraphs = $service->documentParagraphs($request, TenantContext::current());

            return [$paragraphs, (new DocumentPdf())->html($document, $paragraphs)];
        });
        $this->assertSame([
            'Atesta-se que Ana Exemplo, contribuinte fiscal n.º 123456789, reside em Rua de Exemplo, 1, na freguesia de ' . $this->_tenant->name . '.',
            'Atestado passado nos termos da lei.',
        ], $paragraphs);
        $this->assertStringContainsString('<p>Atestado passado nos termos da lei.</p>', $html);
        $this->assertStringContainsString('Maria Exemplo', $html);
        $this->assertStringContainsString($document->formattedCode(), $html);
        $item = $this->withTenant($this->_tenant, fn () => Inbox::forSource('services', $requestId));
        $this->assertSame('done', $item->status);
        $emails = $this->sentEmails();
        $this->assertSame('ana@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('Concluído', end($emails)['subject']);
        $this->assertStringContainsString($document->formattedCode(), end($emails)['body']);

        // Issued once.
        $this->post(self::HOST, $path . '/emitir');
        $this->assertSame(1, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceDocuments')->find()->count()));
        $this->_logout();

        // The fregues downloads it, also from "Os meus documentos" of the
        // Balcão digital; another fregues cannot.
        $this->_login('ana@exemplo.test');
        $this->get(self::HOST, '/servicos/pedidos/' . $requestId);
        $this->assertStringContainsString('/ficheiros/' . $pdfFile->uuid, $this->body());
        $this->get(self::HOST, '/balcao');
        $this->assertStringContainsString('href="/balcao/documentos" class="task-card"', $this->body());
        $this->get(self::HOST, '/balcao/documentos');
        $this->assertStringContainsString('<a href="/ficheiros/' . $pdfFile->uuid . '">Atestado de residência</a>', $this->body());
        $this->assertStringContainsString('N.º 1/' . gmdate('Y'), $this->body());
        $this->get(self::HOST, '/ficheiros/' . $pdfFile->uuid);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringStartsWith('application/pdf', (string)$this->header('Content-Type'));
        $this->_logout();
        $this->_login('rui@exemplo.test');
        $this->get(self::HOST, '/ficheiros/' . $pdfFile->uuid);
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/balcao/documentos');
        $this->assertStringContainsString('Ainda não há documentos emitidos para si.', $this->body());
        $this->get(self::HOST, '/servicos/pedidos/' . $requestId);
        $this->assertSame(404, $this->statusCode());
        $this->_logout();

        // Anyone verifies the code (with or without dashes, any case).
        $code = (string)$document->verification_code;
        $this->get(self::HOST, '/servicos/verificar/' . $code);
        $this->assertStringContainsString('Documento verdadeiro', $this->body());
        $this->assertStringContainsString('Ana Exemplo', $this->body());
        $this->get(self::HOST, '/servicos/verificar?codigo=' . strtolower(implode('-', str_split($code, 4))));
        $this->assertStringContainsString('Documento verdadeiro', $this->body());
        $this->get(self::HOST, '/servicos/verificar?codigo=AAAA-BBBB-CCCC');
        $this->assertStringContainsString('Não encontrámos nenhum documento', $this->body());
    }

/**
 * A placeholder of the text that is not a question of the service prevents
 * the document, and the service's page says so.
 *
 * @return void
 */
    public function testUnknownPlaceholderPreventsTheDocument(): void {
        $service = $this->withTenant($this->_tenant, function () {
            $service = TableRegistry::get('Services.Services')->save([
                'slug' => 'declaracao',
                'title' => 'Declaração',
                'summary' => 'Resumo.',
                'request_mode' => 'online',
                'identity_check' => 'in_person',
                'witnesses' => 0,
                'witness_fields' => [],
                'handled_in' => 'platform',
                'issues_document' => 1,
                'document_text' => 'Declara-se que {nome} vive em {morada}.',
                'restricted' => 0,
                'published' => 1,
            ]);

            return $service;
        });
        $requestId = $this->_apply($service, []);

        $this->_login('admin@documentos.example');
        $this->get(self::HOST, '/gestao/servicos/' . $service->id);
        $this->assertStringContainsString('que não é uma pergunta deste serviço', $this->body());
        $this->get(self::HOST, '/gestao/servicos/pedidos/' . $requestId);
        $this->assertStringContainsString('{morada}', $this->body());
        $this->post(self::HOST, '/gestao/servicos/pedidos/' . $requestId . '/emitir');
        $this->assertNull($this->_document($requestId));
    }

/**
 * Fields of the service form of an atestado.
 *
 * @param array<string, mixed> $overrides Values to change.
 * @return array<string, mixed>
 */
    private function _serviceFields(array $overrides = []): array {
        return $overrides + [
            'title' => 'Atestado de residência',
            'summary' => 'Confirma que vive na freguesia.',
            'description' => '',
            'required_documents' => 'Documento de identificação',
            'attendance' => '',
            'response_days' => '',
            'fee' => '',
            'request_mode' => 'both',
            'identity_check' => 'in_person',
            'witnesses' => '0',
            'witness_fields' => [],
            'handled_in' => 'platform',
            'external_system' => '',
            'issues_document' => '1',
            'document_title' => '',
            'document_text' => "Atesta-se que {nome}, contribuinte fiscal n.º {nif}, reside em {morada}, na freguesia de {freguesia}.\n\nAtestado passado nos termos da lei.",
            'restricted' => '1',
            'retention_months' => '',
            'published' => '1',
        ];
    }

/**
 * Adds a required question to a service (management area, logged in).
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param string $label Question.
 * @param string $type Type.
 * @return void
 */
    private function _addField(Entity $service, string $label, string $type): void {
        $this->get(self::HOST, '/gestao/servicos/' . $service->id . '/campos/novo');
        $this->post(self::HOST, '/gestao/servicos/' . $service->id . '/campos/novo', ['service_field__main' => ['label' => $label, 'type' => $type, 'options' => '', 'description' => '', 'required' => '1']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
    }

/**
 * Ana asks for a service (logged in, then out again).
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param array<string, string> $fields Answers.
 * @return int Id of the request.
 */
    private function _apply(Entity $service, array $fields): int {
        $this->_login('ana@exemplo.test');
        $this->get(self::HOST, '/servicos/' . $service->slug . '/pedir');
        $this->postMultipart(self::HOST, '/servicos/' . $service->slug . '/pedir', ['service_request__main' => $fields + ['name' => 'Ana Exemplo', 'phone' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        preg_match('#/servicos/pedidos/(\d+)$#', (string)$this->location(), $match);
        $this->assertNotEmpty($match);
        $this->_logout();

        return (int)$match[1];
    }

/**
 * The document of a request, or null.
 *
 * @param int $requestId Request.
 * @return \Nata\ORM\Entity|null
 */
    private function _document(int $requestId): ?Entity {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceDocuments')->ofRequest($requestId));
    }

/**
 * Logs in.
 *
 * @param string $email Account.
 * @return void
 */
    private function _login(string $email): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

/**
 * Logs out.
 *
 * @return void
 */
    private function _logout(): void {
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
    }

}
