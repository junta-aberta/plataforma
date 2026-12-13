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
use App\Core\Content\ActionLinks;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The ready-made services (meeting with the executivo, access to documents),
 * from end to end through real requests: the junta adds one to its catalog
 * from the template and publishes it; someone without an account asks for it
 * and confirms the email; the request reaches the inbox; the junta answers and
 * concludes it; the person sees the status and the answer with the follow-up
 * code. Each template is offered once; another tenant does not see the request.
 */
class ServiceTemplatesHttpTest extends HttpTestCase {

    use RequestsServices;

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'modelos.localhost';

/**
 * Host of another tenant.
 *
 * @var string
 */
    private const OTHER_HOST = 'outra.localhost';

/**
 * Password of every test account.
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
 * Tenant with the services feature, a staff member and a junta admin; another
 * tenant with the same feature.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('modelos', ['email' => 'geral@modelos.example']);
        $this->setFeatures($this->_tenant, ['services' => true, 'requests' => true]);
        $other = $this->createTenant('outra');
        $this->setFeatures($other, ['services' => true]);
        $this->withTenant($this->_tenant, function () {
            $actor = Actor::console(new ConsoleCommand());
            foreach (['staff@modelos.example' => Roles::STAFF, 'admin@modelos.example' => Roles::JUNTA_ADMIN] as $email => $role) {
                $account = TableRegistry::get('Auth.Users')->save([
                    'email' => $email,
                    'name' => ucfirst(strtok($email, '@')) . ' Exemplo',
                    'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                    'active' => 1,
                ]);
                Roles::assign((int)$account->id, $role, $actor);
            }
        });
    }

/**
 * Meeting with the executivo: asked, received, answered with the date,
 * concluded, followed with the code.
 *
 * @return void
 */
    public function testMeetingRequestFromTheTemplate(): void {
        $service = $this->_addFromTemplate('meeting', 'Pedido de reunião com o executivo');
        $this->assertSame(10, (int)$service->response_days);
        $this->assertSame('none', $service->identity_check);

        $request = $this->_askWithoutAccount($service, [
            'field_assunto' => 'Muro caído na Rua da Fonte',
            'field_pormenores' => '',
            'field_com_quem' => 'Presidente da Junta',
            'field_como' => 'Na junta',
            'field_disponibilidade' => 'Terças de manhã',
        ]);
        $this->assertSame('Muro caído na Rua da Fonte', $request->answer('assunto'));
        $this->assertSame('Presidente da Junta', $request->answer('com_quem'));
        $code = $this->_codeInLastEmail('marta@exemplo.test');

        $this->_juntaAnswers($request, 'Proposta: terça-feira, dia 15, às 10h00, na sede da junta.', 'done');
        $this->_seesStatus($code, 'marta@exemplo.test', 'Concluído', 'Proposta: terça-feira, dia 15, às 10h00, na sede da junta.');
    }

/**
 * Access to administrative documents: asked, received, answered, followed
 * with the code; a wrong choice is refused and nothing is saved.
 *
 * @return void
 */
    public function testDocumentAccessRequestFromTheTemplate(): void {
        $service = $this->_addFromTemplate('document_access', 'Acesso a documentos administrativos');
        $this->get(self::HOST, '/servicos/' . $service->slug);
        $this->assertStringContainsString('Lei n.º 26/2016', $this->body());

        $this->get(self::HOST, '/servicos/' . $service->slug . '/pedir');
        $this->postMultipart(self::HOST, '/servicos/' . $service->slug . '/pedir', ['service_request__main' => [
            'name' => 'Marta Exemplo',
            'email' => 'marta@exemplo.test',
            'phone' => '',
            'field_documentos' => 'Ata da reunião do executivo de março.',
            'field_forma' => 'Por pombo-correio',
        ]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escolha uma das opções.', $this->body());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequests')->find()->count()));

        $request = $this->_askWithoutAccount($service, [
            'field_documentos' => 'Ata da reunião do executivo de março.',
            'field_forma' => 'Cópia digital, por email',
        ]);
        $code = $this->_codeInLastEmail('marta@exemplo.test');

        // While open, the person sees "Recebido"; the wrong email finds nothing.
        $this->_seesStatus($code, 'marta@exemplo.test', 'Recebido', null);
        $this->get(self::HOST, '/consultar-pedido');
        $this->post(self::HOST, '/consultar-pedido', ['inbox__lookup' => ['code' => $code, 'email' => 'outra@exemplo.test']]);
        $this->assertStringContainsString('Não encontrámos nenhum pedido', $this->body());
        $this->assertStringNotContainsString('Ata da reunião', $this->body());

        // Another tenant never finds it.
        $this->get(self::OTHER_HOST, '/consultar-pedido');
        $this->post(self::OTHER_HOST, '/consultar-pedido', ['inbox__lookup' => ['code' => $code, 'email' => 'marta@exemplo.test']]);
        $this->assertStringContainsString('Não encontrámos nenhum pedido', $this->body());

        $this->_juntaAnswers($request, 'Segue em anexo a cópia digital da ata.', 'done');
        $this->_seesStatus(strtolower(str_replace('-', ' ', $code)), ' Marta@Exemplo.TEST ', 'Concluído', 'Segue em anexo a cópia digital da ata.');
    }

/**
 * The burn registration: the rules on the page, the request with the date,
 * the place and the reason, followed in the inbox as handled in the platform
 * of ICNF; once published, /tempo links to it (ActionLinks 'burn.request').
 *
 * @return void
 */
    public function testBurnRegistrationFromTheTemplate(): void {
        $this->assertNull($this->withTenant($this->_tenant, fn () => ActionLinks::get('burn.request')), 'Not before the junta publishes it.');
        $service = $this->_addFromTemplate('burn', 'Registo de queima de amontoados');
        $this->assertSame('external', $service->handled_in);
        $this->assertSame('Plataforma Queimas e Queimadas do ICNF', $service->external_system);
        $this->get(self::HOST, '/servicos/' . $service->slug);
        $this->assertStringContainsString('Decreto-Lei n.º 82/2021', $this->body());
        $this->assertStringContainsString('pedido de autorização à câmara municipal', $this->body());

        $request = $this->_askWithoutAccount($service, [
            'field_nif' => '123456789',
            'field_dia' => gmdate('Y-m-d', time() + 3 * 86400),
            'field_local' => 'Rua da Fonte, terreno atrás da capela',
            'field_motivo' => 'Gestão de sobrantes agrícolas',
            'field_o_que' => 'Ramos da poda das videiras',
            'field_apoio' => 'Não',
        ]);
        $this->assertSame('Gestão de sobrantes agrícolas', $request->answer('motivo'));
        $this->assertSame('Rua da Fonte, terreno atrás da capela', $request->answer('local'));

        $this->assertSame(['label' => 'Pedir à junta para registar', 'url' => '/servicos/' . $service->slug], $this->withTenant($this->_tenant, fn () => ActionLinks::get('burn.request')));
    }

/**
 * Each template is offered once; the service starts hidden and only the
 * junta's management area adds it.
 *
 * @return void
 */
    public function testTemplateIsOfferedOnceAndStartsHidden(): void {
        $this->get(self::HOST, '/gestao/servicos/modelos');
        $this->assertSame(302, $this->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->location());

        $this->_login('staff@modelos.example');
        $this->get(self::HOST, '/gestao/servicos');
        $this->assertStringContainsString('Serviços prontos a usar', $this->body());
        $this->assertStringContainsString('Pedido de reunião com o executivo', $this->body());
        $this->get(self::HOST, '/gestao/servicos/modelos');
        $this->post(self::HOST, '/gestao/servicos/modelos', ['template' => 'meeting']);
        $this->assertSame(303, $this->statusCode());
        $service = $this->_service('Pedido de reunião com o executivo');
        $this->assertSame(0, (int)$service->published);
        $this->assertCount(5, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceFields')->ofService((int)$service->id)));

        $this->get(self::HOST, '/gestao/servicos/modelos');
        $this->assertStringNotContainsString('value="meeting"', $this->body());
        $this->assertStringContainsString('value="document_access"', $this->body());
        $this->post(self::HOST, '/gestao/servicos/modelos', ['template' => 'meeting']);
        $this->assertSame(1, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.Services')->find()->count()));
        $this->post(self::HOST, '/gestao/servicos/modelos', ['template' => 'nao-existe']);
        $this->assertSame(1, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.Services')->find()->count()));
        $this->_logout();

        // Hidden: not on the site.
        $this->get(self::HOST, '/servicos/' . $service->slug);
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The junta adds a template and publishes it through the service's form.
 *
 * @param string $key Template.
 * @param string $title Title of the service.
 * @return \Nata\ORM\Entity The published service.
 */
    private function _addFromTemplate(string $key, string $title): Entity {
        $this->_login('staff@modelos.example');
        $this->get(self::HOST, '/gestao/servicos/modelos');
        $this->post(self::HOST, '/gestao/servicos/modelos', ['template' => $key]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $service = $this->_service($title);
        $this->assertStringEndsWith('/gestao/servicos/' . $service->id, (string)$this->location());

        $this->get(self::HOST, '/gestao/servicos/' . $service->id . '/editar');
        $this->post(self::HOST, '/gestao/servicos/' . $service->id . '/editar', ['service__main' => [
            'title' => (string)$service->title,
            'summary' => (string)$service->summary,
            'description' => (string)$service->description,
            'required_documents' => '',
            'attendance' => '',
            'response_days' => (string)$service->response_days,
            'fee' => (string)$service->fee,
            'request_mode' => (string)$service->request_mode,
            'identity_check' => (string)$service->identity_check,
            'witnesses' => '0',
            'witness_fields' => [],
            'witnesses_registered' => [],
            'handled_in' => (string)$service->handled_in,
            'external_system' => (string)$service->external_system,
            'issues_document' => [],
            'document_title' => '',
            'document_text' => '',
            'restricted' => [],
            'retention_months' => (string)$service->retention_months,
            'published' => '1',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->_logout();
        $service = $this->_service($title);
        $this->assertSame(1, (int)$service->published);

        return $service;
    }

/**
 * Someone without an account asks for a service and confirms the email.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param array<string, string> $answers Answers (field_<key> => value).
 * @return \Nata\ORM\Entity The confirmed request.
 */
    private function _askWithoutAccount(Entity $service, array $answers): Entity {
        $this->_sendServiceRequest(self::HOST, (string)$service->slug, [
            'name' => 'Marta Exemplo',
            'email' => 'marta@exemplo.test',
            'phone' => '',
        ] + $answers);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/servicos/enviado', (string)$this->location());

        $link = $this->linkInLastEmail('/servicos/acompanhar/');
        $this->get(self::HOST, $link);
        $this->post(self::HOST, $link, ['confirm' => '1']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, $link);
        $this->assertStringContainsString('Código para acompanhar', $this->body());

        $request = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.service_id' => (int)$service->id])->first());
        $this->assertNotNull($request);
        $this->assertNotNull($request->confirmed_at);

        return $request;
    }

/**
 * The junta finds the request in the inbox, answers the person and changes
 * the status.
 *
 * @param \Nata\ORM\Entity $request Request.
 * @param string $message Answer to the person.
 * @param string $status New status.
 * @return void
 */
    private function _juntaAnswers(Entity $request, string $message, string $status): void {
        $this->_login('staff@modelos.example');
        $this->get(self::HOST, '/gestao/pedidos?tipo=servicos');
        $this->assertStringContainsString('href="/gestao/servicos/pedidos/' . $request->id . '"', $this->body());
        $path = '/gestao/servicos/pedidos/' . $request->id;
        $this->get(self::HOST, $path);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Marta Exemplo', $this->body());

        $before = count($this->sentEmails());
        $this->post(self::HOST, $path, ['inbox__message' => ['body' => $message]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, $path);
        $this->post(self::HOST, $path, ['inbox__update' => ['status' => $status, 'assignee_id' => '', 'due_on' => '', 'external_reference' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->_logout();

        // The message and the new status went to the person, with the code.
        $emails = array_slice($this->sentEmails(), $before);
        $this->assertSame(['marta@exemplo.test', 'marta@exemplo.test'], array_column($emails, 'to'));
        $this->assertStringContainsString($message, $emails[0]['body']);
        $this->assertStringContainsString('/consultar-pedido', $emails[1]['body']);
    }

/**
 * The person looks the request up with the code and the email.
 *
 * @param string $code Code as typed.
 * @param string $email Email as typed.
 * @param string $status Public status label expected.
 * @param string|null $message Message of the junta expected, if any.
 * @return void
 */
    private function _seesStatus(string $code, string $email, string $status, ?string $message): void {
        $this->get(self::HOST, '/consultar-pedido');
        $this->assertSame(200, $this->statusCode());
        $this->post(self::HOST, '/consultar-pedido', ['inbox__lookup' => ['code' => $code, 'email' => $email]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('<span class="status-badge status-', $this->body());
        $this->assertStringContainsString('>' . $status . '</span>', $this->body());
        if ($message !== null) {
            $this->assertStringContainsString($message, $this->body());
        }
        $this->assertStringNotContainsString('nota interna', strtolower($this->body()));
    }

/**
 * The follow-up code in the last email to someone.
 *
 * @param string $to Recipient.
 * @return string Code ("ABCDE-FGHJK").
 */
    private function _codeInLastEmail(string $to): string {
        $emails = array_values(array_filter($this->sentEmails(), fn (array $email) => $email['to'] === $to));
        $this->assertNotEmpty($emails);
        $this->assertSame(1, preg_match('/código ([A-Z2-9]{5}-[A-Z2-9]{5})/', end($emails)['body'], $match), 'No follow-up code in the email.');

        return $match[1];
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
