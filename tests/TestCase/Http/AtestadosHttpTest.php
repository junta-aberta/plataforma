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
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Atestados through real requests: a fregues asks (logged in, with a
 * document), the junta issues the numbered PDF or refuses it, the fregues
 * downloads it and anyone can verify the code. The module's permission is
 * required on top of the management role.
 */
class AtestadosHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'atestados.localhost';

/**
 * Field prefix of the request form.
 *
 * @var string
 */
    private const FORM = 'atestado_request__main';

/**
 * Password of every test account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * A valid NIF (check digit) of the tests.
 *
 * @var string
 */
    private const NIF = '123456789';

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
 * Tenant with the atestados feature; a fregues, another fregues, a staff
 * member without the permission and a junta admin with it.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('atestados', ['email' => 'geral@atestados.example', 'concelho' => 'Exemplo']);
        $this->setFeatures($this->_tenant, ['atestados' => true]);
        $this->withTenant($this->_tenant, function () {
            $actor = Actor::console(new ConsoleCommand());
            foreach ([
                'ana@exemplo.test' => Roles::FREGUES,
                'rui@exemplo.test' => Roles::FREGUES,
                'staff@atestados.example' => Roles::STAFF,
                'admin@atestados.example' => Roles::JUNTA_ADMIN,
            ] as $email => $role) {
                $account = TableRegistry::get('Auth.Users')->save([
                    'email' => $email,
                    'name' => ucfirst(strtok($email, '@')),
                    'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                    'active' => 1,
                ]);
                Roles::assign((int)$account->id, $role, $actor);
                $this->_accounts[$email] = $account;
            }
            Permissions::grant((int)$this->_accounts['admin@atestados.example']->id, 'atestados', 'manage', $actor);
        });
    }

/**
 * Request, signatory, issue, download and verification.
 *
 * @return void
 */
    public function testRequestIssueDownloadAndVerify(): void {
        $this->get(self::HOST, '/atestados');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Atestado de residência', $this->body());

        // Asking needs an account: the login brings the fregues back to the form.
        $this->get(self::HOST, '/atestados/pedir');
        $this->assertSame(302, $this->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->location());
        $this->_login('ana@exemplo.test');
        $this->assertStringEndsWith('/atestados/pedir', (string)$this->location());

        $this->get(self::HOST, '/atestados/pedir?tipo=household');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('enctype="multipart/form-data"', $this->body());

        // Household without its members; then a wrong NIF.
        $this->postMultipart(self::HOST, '/atestados/pedir', [self::FORM => ['details' => ''] + $this->_requestFields()]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Indique as pessoas do agregado familiar', $this->body());
        $this->postMultipart(self::HOST, '/atestados/pedir', [self::FORM => ['tax_number' => '123456780'] + $this->_requestFields()]);
        $this->assertStringContainsString('Tem de ser um NIF válido.', $this->body());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Atestados.AtestadoRequests')->find()->count()));

        $this->postMultipart(self::HOST, '/atestados/pedir', [self::FORM => $this->_requestFields()], [
            'attachments' => [['name' => 'comprovativo.pdf', 'type' => 'application/pdf', 'content' => "%PDF-1.4\n%comprovativo de teste\n"]],
        ]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $request = $this->_atestado();
        $this->assertSame('submitted', $request->status);
        $this->assertSame(self::NIF, $request->tax_number);
        $this->assertSame((int)$this->_accounts['ana@exemplo.test']->id, (int)$request->user_id);
        $recipients = array_column($this->sentEmails(), 'to');
        $this->assertContains('ana@exemplo.test', $recipients);
        $this->assertContains('geral@atestados.example', $recipients);
        $attachment = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Atestados.AtestadoAttachments')->filesOf((int)$request->id))[0];
        $this->get(self::HOST, '/ficheiros/' . $attachment->uuid);
        $this->assertSame(200, $this->statusCode());

        // A management role is not enough.
        $this->_logout();
        $this->_login('staff@atestados.example');
        $this->get(self::HOST, '/gestao/atestados');
        $this->assertSame(403, $this->statusCode());
        $this->get(self::HOST, '/ficheiros/' . $attachment->uuid);
        $this->assertSame(404, $this->statusCode());

        // The junta admin with the permission: no signatory yet, so no issuing.
        $this->_logout();
        $this->_login('admin@atestados.example');
        $this->get(self::HOST, '/gestao/atestados');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Ainda não está definido quem assina', $this->body());
        $this->post(self::HOST, '/gestao/atestados/' . $request->id . '/emitir');
        $this->assertSame('submitted', $this->_atestado()->status);

        $this->get(self::HOST, '/gestao/atestados/configuracao');
        $this->postMultipart(self::HOST, '/gestao/atestados/configuracao', ['settings__main' => [
            'signatory_name' => 'Maria Exemplo',
            'signatory_role' => '',
        ]], ['signature' => [['name' => 'assinatura.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/gestao/atestados/' . $request->id);
        $this->assertStringContainsString('comprovativo.pdf', $this->body());
        $this->post(self::HOST, '/gestao/atestados/' . $request->id . '/emitir');
        $this->assertSame(303, $this->statusCode(), $this->body());
        $issued = $this->_atestado();
        $this->assertSame('issued', $issued->status);
        $this->assertSame(1, (int)$issued->number);
        $this->assertSame((int)gmdate('Y'), (int)$issued->year);
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{12}$/', (string)$issued->verification_code);
        $pdfFile = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$issued->file_id])->first());
        $this->assertStringStartsWith('%PDF', (string)file_get_contents(FileStorage::absolutePath($pdfFile)));
        $emails = $this->sentEmails();
        $this->assertSame('ana@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('O seu atestado está pronto', end($emails)['subject']);

        // The fregues downloads it; another fregues cannot.
        $this->_logout();
        $this->_login('ana@exemplo.test');
        $this->get(self::HOST, '/atestados');
        $this->assertStringContainsString('/ficheiros/' . $pdfFile->uuid, $this->body());
        $this->get(self::HOST, '/ficheiros/' . $pdfFile->uuid);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringStartsWith('application/pdf', (string)$this->header('Content-Type'));
        $this->_logout();
        $this->_login('rui@exemplo.test');
        $this->get(self::HOST, '/ficheiros/' . $pdfFile->uuid);
        $this->assertSame(404, $this->statusCode());

        // Anyone verifies the code (with or without dashes, any case).
        $this->_logout();
        $code = (string)$issued->verification_code;
        $this->get(self::HOST, '/atestados/verificar/' . $code);
        $this->assertStringContainsString('Atestado verdadeiro', $this->body());
        $this->assertStringContainsString('Ana Exemplo', $this->body());
        $this->get(self::HOST, '/atestados/verificar?codigo=' . strtolower(implode('-', str_split($code, 4))));
        $this->assertStringContainsString('Atestado verdadeiro', $this->body());
        $this->get(self::HOST, '/atestados/verificar?codigo=AAAA-BBBB-CCCC');
        $this->assertStringContainsString('Não encontrámos nenhum atestado', $this->body());
    }

/**
 * Refusing needs a reason, which the fregues gets; a request is decided once.
 *
 * @return void
 */
    public function testReject(): void {
        $this->_login('ana@exemplo.test');
        $this->get(self::HOST, '/atestados/pedir');
        $this->postMultipart(self::HOST, '/atestados/pedir', [self::FORM => ['type' => 'residence', 'details' => ''] + $this->_requestFields()]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $request = $this->_atestado();
        $this->_logout();

        $this->_login('admin@atestados.example');
        $this->get(self::HOST, '/gestao/atestados/' . $request->id);
        $this->post(self::HOST, '/gestao/atestados/' . $request->id . '/recusar', ['atestado_request__reject' => ['reason' => '']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame('submitted', $this->_atestado()->status);

        $this->post(self::HOST, '/gestao/atestados/' . $request->id . '/recusar', ['atestado_request__reject' => ['reason' => 'Falta o comprovativo de morada.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('rejected', $this->_atestado()->status);
        $emails = $this->sentEmails();
        $this->assertSame('ana@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('Falta o comprovativo de morada.', end($emails)['body']);

        $this->post(self::HOST, '/gestao/atestados/' . $request->id . '/emitir');
        $this->assertSame('rejected', $this->_atestado()->status);
    }

/**
 * Fields of a valid household request.
 *
 * @return array<string, string>
 */
    private function _requestFields(): array {
        return [
            'type' => 'household',
            'full_name' => 'Ana Exemplo',
            'tax_number' => self::NIF,
            'address' => 'Rua de Exemplo, 1, 0000-000 Exemplo',
            'resident_since' => '2015',
            'purpose' => 'apresentar na escola',
            'details' => "Ana Exemplo, a própria, 1980-01-01\nJoão Exemplo, filho, 2012-05-05",
        ];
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

/**
 * The (only) request of the test tenant.
 *
 * @return \Nata\ORM\Entity
 */
    private function _atestado(): Entity {
        $request = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Atestados.AtestadoRequests')->find()->first());
        $this->assertNotNull($request);

        return $request;
    }

}
