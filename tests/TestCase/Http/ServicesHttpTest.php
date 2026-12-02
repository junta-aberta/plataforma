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
use App\Core\Content\Slugs;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Services through real requests: a service and its online form made only in
 * the management area, requested by a fregues (account, identity checked in
 * person) or by anyone with a confirmed email (no identity check), with
 * witnesses, seen by the junta; the requests of a service with sensitive data
 * need the permission.
 */
class ServicesHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'servicos.localhost';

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
 * Tenant with the services feature; a fregues, a staff member without the
 * permission and a junta admin with it.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('servicos', ['email' => 'geral@servicos.example']);
        $this->setFeatures($this->_tenant, ['services' => true]);
        $this->withTenant($this->_tenant, function () {
            $actor = Actor::console(new ConsoleCommand());
            foreach ([
                'ana@exemplo.test' => Roles::FREGUES,
                'staff@servicos.example' => Roles::STAFF,
                'admin@servicos.example' => Roles::JUNTA_ADMIN,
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
            Permissions::grant((int)$this->_accounts['admin@servicos.example']->id, 'services', 'restricted', $actor);
        });
    }

/**
 * A service made in the management area, requested by a fregues with an
 * account, seen by the junta.
 *
 * @return void
 */
    public function testServiceMadeInManagementAndRequestedWithAccount(): void {
        $this->_login('staff@servicos.example');
        $this->get(self::HOST, '/gestao/servicos/novo');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringNotContainsString('strong', $this->body());

        $this->post(self::HOST, '/gestao/servicos/novo', ['service__main' => $this->_serviceFields(['handled_in' => 'external', 'external_system' => ''])]);
        $this->assertStringContainsString('Indique o sistema onde o serviço é tratado.', $this->body());
        $this->post(self::HOST, '/gestao/servicos/novo', ['service__main' => $this->_serviceFields()]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $service = $this->_service('Declaração de exemplo');
        $this->assertSame('declaracao-de-exemplo', $service->slug);
        $this->assertSame('in_person', $service->identity_check);
        $this->assertSame(['name', 'id_number'], $service->witnessFieldKeys());
        $this->assertStringEndsWith('/gestao/servicos/' . $service->id, (string)$this->location());

        $this->get(self::HOST, '/gestao/servicos/' . $service->id . '/campos/novo');
        $this->post(self::HOST, '/gestao/servicos/' . $service->id . '/campos/novo', ['service_field__main' => ['label' => 'Escola', 'type' => 'choice', 'options' => 'Uma só', 'description' => '', 'required' => '1']]);
        $this->assertStringContainsString('Escreva pelo menos duas opções', $this->body());
        $this->post(self::HOST, '/gestao/servicos/' . $service->id . '/campos/novo', ['service_field__main' => ['label' => 'Escola', 'type' => 'choice', 'options' => "Escola do Vale\n\nEscola da Serra", 'description' => '', 'required' => '1']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->post(self::HOST, '/gestao/servicos/' . $service->id . '/campos/novo', ['service_field__main' => ['label' => 'NIF', 'type' => 'tax_number', 'options' => '', 'description' => '', 'required' => '1']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $fields = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceFields')->ofService((int)$service->id));
        $this->assertSame(['escola', 'nif'], array_map(fn ($field) => $field->field_key, $fields));
        $this->assertSame("Escola do Vale\nEscola da Serra", $fields[0]->options);

        // NIF first.
        $this->post(self::HOST, '/gestao/servicos/campos/' . $fields[1]->id . '/subir');
        $this->get(self::HOST, '/gestao/servicos/' . $service->id);
        $this->assertLessThan(strpos($this->body(), '>Escola<'), strpos($this->body(), '>NIF<'));
        $this->_logout();

        // Public catalog and page; asking needs an account and comes back.
        $this->get(self::HOST, '/servicos');
        $this->assertStringContainsString('Declaração de exemplo', $this->body());
        $this->get(self::HOST, '/servicos/declaracao-de-exemplo');
        $this->assertStringContainsString('Precisa de 2 testemunhas', $this->body());
        $this->assertStringContainsString('recenseadas nesta freguesia', $this->body());
        $this->get(self::HOST, '/servicos/declaracao-de-exemplo/pedir');
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->location());
        $this->_login('ana@exemplo.test');
        $this->assertStringEndsWith('/servicos/declaracao-de-exemplo/pedir', (string)$this->location());

        $this->get(self::HOST, '/servicos/declaracao-de-exemplo/pedir');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('enctype="multipart/form-data"', $this->body());
        $this->assertStringContainsString('Testemunha 2', $this->body());
        $this->assertStringNotContainsString('name="service_request__main[email]"', $this->body());

        $this->postMultipart(self::HOST, '/servicos/declaracao-de-exemplo/pedir', ['service_request__main' => ['field_nif' => '123456780'] + $this->_requestFields()]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Tem de ser um NIF válido.', $this->body());
        $this->postMultipart(self::HOST, '/servicos/declaracao-de-exemplo/pedir', ['service_request__main' => ['witness2_id_number' => ''] + $this->_requestFields()]);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame(0, $this->_requestCount());

        $this->postMultipart(self::HOST, '/servicos/declaracao-de-exemplo/pedir', ['service_request__main' => $this->_requestFields()], [
            'attachments' => [['name' => 'comprovativo.pdf', 'type' => 'application/pdf', 'content' => "%PDF-1.4\n%comprovativo de teste\n"]],
        ]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $request = $this->_serviceRequest();
        $this->assertStringEndsWith('/servicos/pedidos/' . $request->id, (string)$this->location());
        $this->assertSame((int)$this->_accounts['ana@exemplo.test']->id, (int)$request->user_id);
        $this->assertSame('ana@exemplo.test', $request->email);
        $this->assertNotNull($request->confirmed_at);
        $this->assertSame(self::NIF, $request->answer('nif'));
        $this->assertSame('Escola da Serra', $request->answer('escola'));
        $this->assertSame(['Nome completo' => 'Rui Testemunha', 'N.º do documento de identificação' => '11111111'], $request->witnessList()[0]);
        $recipients = array_column($this->sentEmails(), 'to');
        $this->assertContains('ana@exemplo.test', $recipients);
        $this->assertContains('geral@servicos.example', $recipients);

        $this->get(self::HOST, '/servicos/pedidos');
        $this->assertStringContainsString('Declaração de exemplo', $this->body());
        $this->get(self::HOST, '/servicos/pedidos/' . $request->id);
        $this->assertStringContainsString('Escola da Serra', $this->body());
        $attachment = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequestFiles')->filesOf((int)$request->id))[0];
        $this->get(self::HOST, '/ficheiros/' . $attachment->uuid);
        $this->assertSame(200, $this->statusCode());
        $this->_logout();

        // The junta sees it (no sensitive data: any management role).
        $this->_login('staff@servicos.example');
        $this->get(self::HOST, '/gestao/pedidos?tipo=servicos');
        $this->assertStringContainsString('href="/gestao/servicos/pedidos/' . $request->id . '"', $this->body());
        $this->get(self::HOST, '/gestao/servicos/pedidos/' . $request->id);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Rui Testemunha', $this->body());
        $this->assertStringContainsString('comprovativo.pdf', $this->body());
        $this->get(self::HOST, '/ficheiros/' . $attachment->uuid);
        $this->assertSame(200, $this->statusCode());

        // A service with requests is not deleted.
        $this->post(self::HOST, '/gestao/servicos/' . $service->id . '/apagar');
        $this->assertNotNull($this->_service('Declaração de exemplo'));
    }

/**
 * A service without an identity check: anyone asks with an email, which is
 * confirmed through the link before the request reaches the junta.
 *
 * @return void
 */
    public function testRequestWithoutAccountNeedsTheEmailConfirmed(): void {
        $service = $this->_createService(['identity_check' => 'none', 'witnesses' => 0, 'title' => 'Cartão de residente']);

        $this->get(self::HOST, '/servicos/' . $service->slug . '/pedir');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('name="service_request__main[email]"', $this->body());
        $this->postMultipart(self::HOST, '/servicos/' . $service->slug . '/pedir', ['service_request__main' => [
            'name' => 'Beatriz Exemplo',
            'email' => ' Beatriz@Exemplo.TEST ',
            'phone' => '',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/servicos/enviado', (string)$this->location());
        $request = $this->_serviceRequest();
        $this->assertNull($request->user_id);
        $this->assertSame('beatriz@exemplo.test', $request->email);
        $this->assertNull($request->confirmed_at);
        $this->assertSame(['beatriz@exemplo.test'], array_column($this->sentEmails(), 'to'));

        // Not confirmed: the junta does not see it.
        $this->_login('staff@servicos.example');
        $this->get(self::HOST, '/gestao/servicos/pedidos/' . $request->id);
        $this->assertSame(404, $this->statusCode());
        $this->_logout();

        $link = $this->linkInLastEmail('/servicos/acompanhar/');
        $this->get(self::HOST, $link);
        $this->assertStringContainsString('Confirmar o pedido', $this->body());
        $this->post(self::HOST, $link, ['confirm' => '1']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertNotNull($this->_serviceRequest()->confirmed_at);
        $emails = $this->sentEmails();
        $this->assertSame('geral@servicos.example', end($emails)['to']);

        $this->_login('staff@servicos.example');
        $this->get(self::HOST, '/gestao/servicos/pedidos/' . $request->id);
        $this->assertSame(200, $this->statusCode());
    }

/**
 * The requests of a service with sensitive data need the permission; a
 * service only at the counter has no online form.
 *
 * @return void
 */
    public function testSensitiveServiceNeedsThePermission(): void {
        $service = $this->_createService(['restricted' => 1, 'witnesses' => 0]);
        $this->_createService(['title' => 'Só ao balcão', 'request_mode' => 'in_person']);

        $this->get(self::HOST, '/servicos/so-ao-balcao/pedir');
        $this->assertSame(404, $this->statusCode());

        $this->_login('ana@exemplo.test');
        $this->get(self::HOST, '/servicos/' . $service->slug . '/pedir');
        $this->postMultipart(self::HOST, '/servicos/' . $service->slug . '/pedir', ['service_request__main' => ['name' => 'Ana Exemplo', 'phone' => '']], [
            'attachments' => [['name' => 'rendimentos.pdf', 'type' => 'application/pdf', 'content' => "%PDF-1.4\n%rendimentos\n"]],
        ]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $request = $this->_serviceRequest();
        $attachment = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequestFiles')->filesOf((int)$request->id))[0];
        $this->_logout();

        $this->_login('staff@servicos.example');
        $this->get(self::HOST, '/gestao/pedidos');
        $this->assertStringNotContainsString('/gestao/servicos/pedidos/' . $request->id, $this->body());
        $this->get(self::HOST, '/gestao/servicos/pedidos/' . $request->id);
        $this->assertSame(403, $this->statusCode());
        $this->get(self::HOST, '/ficheiros/' . $attachment->uuid);
        $this->assertSame(404, $this->statusCode());
        $this->_logout();

        $this->_login('admin@servicos.example');
        $this->get(self::HOST, '/gestao/servicos/pedidos/' . $request->id);
        $this->assertSame(200, $this->statusCode());
        $this->get(self::HOST, '/ficheiros/' . $attachment->uuid);
        $this->assertSame(200, $this->statusCode());
    }

/**
 * Fields of the service form.
 *
 * @param array<string, string> $overrides Values to change.
 * @return array<string, mixed>
 */
    private function _serviceFields(array $overrides = []): array {
        return $overrides + [
            'title' => 'Declaração de exemplo',
            'summary' => 'Um serviço de teste.',
            'description' => '',
            'required_documents' => "Documento de identificação\nComprovativo de morada",
            'attendance' => '',
            'response_days' => '5',
            'fee' => '2,50 €',
            'request_mode' => 'both',
            'identity_check' => 'in_person',
            'witnesses' => '2',
            'witness_fields' => ['id_number'],
            'witnesses_registered' => '1',
            'handled_in' => 'platform',
            'external_system' => '',
            'restricted' => '0',
            'published' => '1',
        ];
    }

/**
 * Fields of a valid request of the service of _serviceFields().
 *
 * @return array<string, string>
 */
    private function _requestFields(): array {
        return [
            'name' => 'Ana Exemplo',
            'phone' => '',
            'field_nif' => self::NIF,
            'field_escola' => 'Escola da Serra',
            'witness1_name' => 'Rui Testemunha',
            'witness1_id_number' => '11111111',
            'witness2_name' => 'Rita Testemunha',
            'witness2_id_number' => '22222222',
        ];
    }

/**
 * A published service saved directly (online, no fields).
 *
 * @param array $values Values to change.
 * @return \Nata\ORM\Entity
 */
    private function _createService(array $values): Entity {
        $title = $values['title'] ?? 'Serviço de teste';

        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.Services')->save($values + [
            'slug' => Slugs::fromText($title),
            'title' => $title,
            'summary' => 'Resumo.',
            'request_mode' => 'online',
            'identity_check' => 'in_person',
            'witnesses' => 0,
            'handled_in' => 'platform',
            'restricted' => 0,
            'published' => 1,
        ]));
    }

/**
 * A service of the test tenant by title.
 *
 * @param string $title Title.
 * @return \Nata\ORM\Entity
 */
    private function _service(string $title): Entity {
        $service = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.Services')->find()->where(['Services.title' => $title])->first());
        $this->assertNotNull($service);

        return $service;
    }

/**
 * The (only) request of the test tenant.
 *
 * @return \Nata\ORM\Entity
 */
    private function _serviceRequest(): Entity {
        $request = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequests')->find()->first());
        $this->assertNotNull($request);

        return $request;
    }

/**
 * Requests of the test tenant.
 *
 * @return int
 */
    private function _requestCount(): int {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequests')->find()->count());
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
