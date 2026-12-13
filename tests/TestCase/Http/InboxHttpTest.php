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
use App\Core\Calendar\BusinessDays;
use App\Core\Inbox\Inbox;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The inbox through real requests: the requests of every module in one list,
 * filtered by type, status and assignee, with the deadline in business days;
 * a request with sensitive data only for whoever has the permission; a
 * service request done only after the checks at the counter; the person
 * told of each change of status.
 */
class InboxHttpTest extends HttpTestCase {

    use RequestsServices;

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'caixa.localhost';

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
 * Accounts of the test: email => entity.
 *
 * @var array<string, \Nata\ORM\Entity>
 */
    private array $_accounts = [];

/**
 * Tenant with services and contact; a fregues, a staff member without the
 * permission of the sensitive services and a junta admin with it.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('caixa', ['email' => 'geral@caixa.example']);
        $this->setFeatures($this->_tenant, ['services' => true, 'requests' => true]);
        $this->withTenant($this->_tenant, function () {
            $actor = Actor::console(new ConsoleCommand());
            foreach ([
                'ana@exemplo.test' => Roles::FREGUES,
                'staff@caixa.example' => Roles::STAFF,
                'admin@caixa.example' => Roles::JUNTA_ADMIN,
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
            Permissions::grant((int)$this->_accounts['admin@caixa.example']->id, 'services', 'restricted', $actor);
        });
    }

/**
 * A service request with the identity checked in person and witnesses: in
 * the inbox with its deadline; done only after both checks; the fregues told
 * of each change.
 *
 * @return void
 */
    public function testServiceRequestNeedsTheChecksBeforeDone(): void {
        $service = $this->_service(['title' => 'Prova de vida', 'slug' => 'prova-de-vida', 'witnesses' => 1, 'response_days' => 5]);
        $requestId = $this->_apply($service, ['witness1_name' => 'Rui Testemunha']);

        $item = $this->_inboxItem('services', $requestId);
        $this->assertSame('new', $item->status);
        $this->assertSame('Prova de vida', $item->title);
        $this->assertSame('/servicos/pedidos/' . $requestId, $item->follow_path);
        $expectedDue = $this->withTenant($this->_tenant, fn () => (new BusinessDays())->add(BusinessDays::today(), 5));
        $this->assertSame($expectedDue, $item->dueDate());

        $this->_login('staff@caixa.example');
        $this->get(self::HOST, '/gestao/pedidos');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('href="/gestao/servicos/pedidos/' . $requestId . '"', $this->body());
        $this->assertStringContainsString('Prova de vida', $this->body());

        $path = '/gestao/servicos/pedidos/' . $requestId;
        $this->get(self::HOST, $path);
        $this->assertStringContainsString('Verificações ao balcão', $this->body());

        // Done before the checks: refused.
        $this->post(self::HOST, $path, ['inbox__update' => $this->_followUp('done')]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('registe que confirmou a identidade', $this->body());
        $this->post(self::HOST, $path . '/identidade');
        $this->assertSame(303, $this->statusCode());
        $this->post(self::HOST, $path, ['inbox__update' => $this->_followUp('done')]);
        $this->assertStringContainsString('registe que confirmou as testemunhas', $this->body());
        $this->post(self::HOST, $path . '/testemunhas');
        $this->assertSame(303, $this->statusCode());
        $request = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.id' => $requestId])->first());
        $this->assertSame((int)$this->_accounts['staff@caixa.example']->id, (int)$request->identity_checked_by);
        $this->assertNotNull($request->witnesses_checked_at);

        // Waiting for the fregues: an email with the link of the request.
        $this->post(self::HOST, $path, ['inbox__update' => $this->_followUp('waiting', (string)$this->_accounts['staff@caixa.example']->id)]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $emails = $this->sentEmails();
        $this->assertSame('ana@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('A aguardar a sua resposta', end($emails)['subject']);
        $this->assertStringContainsString('/servicos/pedidos/' . $requestId, end($emails)['body']);
        // A message to the fregues: emailed now, with the link; a note stays with the junta.
        $this->post(self::HOST, $path, ['inbox__message' => ['body' => 'Traga o cartão de pensionista.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $emails = $this->sentEmails();
        $this->assertSame('ana@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('mensagem da junta', end($emails)['subject']);
        $this->assertStringContainsString('Traga o cartão de pensionista.', end($emails)['body']);
        $this->assertStringContainsString('/servicos/pedidos/' . $requestId, end($emails)['body']);
        $this->post(self::HOST, $path, ['inbox__note' => ['body' => 'Ligou a perguntar o horário.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, $path);
        $this->assertMatchesRegularExpression('#<a href="/gestao/pedidos" class="admin-nav-link" aria-current="page">#', $this->body());
        $this->assertStringContainsString('Ficou responsável pelo pedido', $this->body());
        $this->assertStringContainsString('Mudou o estado para «A aguardar o freguês»', $this->body());
        $this->assertStringContainsString('Ligou a perguntar o horário.', $this->body());
        $this->get(self::HOST, '/gestao/pedidos?responsavel=meus');
        $this->assertStringContainsString('/gestao/servicos/pedidos/' . $requestId, $this->body());
        $this->get(self::HOST, '/gestao/pedidos?responsavel=ninguem');
        $this->assertStringNotContainsString('/gestao/servicos/pedidos/' . $requestId, $this->body());

        // Saving without changes sends nothing; done closes it.
        $count = count($this->sentEmails());
        $this->post(self::HOST, $path, ['inbox__update' => $this->_followUp('waiting', (string)$this->_accounts['staff@caixa.example']->id)]);
        $this->assertCount($count, $this->sentEmails());
        $this->post(self::HOST, $path, ['inbox__update' => $this->_followUp('done')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertNotNull($this->_inboxItem('services', $requestId)->closed_at);
        $this->get(self::HOST, '/gestao/pedidos');
        $this->assertStringNotContainsString('/gestao/servicos/pedidos/' . $requestId, $this->body());
        $this->get(self::HOST, '/gestao/pedidos?estado=fechados');
        $this->assertStringContainsString('/gestao/servicos/pedidos/' . $requestId, $this->body());
        $this->_logout();

        $this->_login('ana@exemplo.test');
        $this->get(self::HOST, '/servicos/pedidos/' . $requestId);
        $this->assertStringContainsString('Concluído', $this->body());
        $this->assertStringContainsString('Traga o cartão de pensionista.', $this->body());
        $this->assertStringNotContainsString('Ligou a perguntar o horário.', $this->body());
    }

/**
 * A request forwarded to another system needs the reference; a request with
 * sensitive data only appears to whoever has the permission; the filter by
 * type.
 *
 * @return void
 */
    public function testForwardedSensitiveAndFilters(): void {
        $external = $this->_service(['title' => 'Recenseamento eleitoral', 'slug' => 'recenseamento', 'handled_in' => 'external', 'external_system' => 'BDRE']);
        $sensitive = $this->_service(['title' => 'Atestado de situação económica', 'slug' => 'situacao-economica', 'restricted' => 1]);
        $externalId = $this->_apply($external);
        $sensitiveId = $this->_apply($sensitive);
        $this->assertSame('services/restricted', $this->_inboxItem('services', $sensitiveId)->permission);

        $this->_login('staff@caixa.example');
        $this->get(self::HOST, '/gestao/pedidos');
        $this->assertStringContainsString('/gestao/servicos/pedidos/' . $externalId, $this->body());
        $this->assertStringNotContainsString('/gestao/servicos/pedidos/' . $sensitiveId, $this->body());
        $this->get(self::HOST, '/gestao/servicos/pedidos/' . $sensitiveId);
        $this->assertSame(403, $this->statusCode());
        $this->post(self::HOST, '/gestao/servicos/pedidos/' . $sensitiveId . '/identidade');
        $this->assertSame(403, $this->statusCode());

        $path = '/gestao/servicos/pedidos/' . $externalId;
        $this->get(self::HOST, $path);
        $this->post(self::HOST, $path, ['inbox__update' => $this->_followUp('forwarded')]);
        $this->assertStringContainsString('Indique para onde foi encaminhado', $this->body());
        $this->post(self::HOST, $path, ['inbox__update' => ['external_reference' => 'BDRE, pedido 2026/17'] + $this->_followUp('forwarded')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $emails = $this->sentEmails();
        $this->assertStringContainsString('BDRE, pedido 2026/17', end($emails)['body']);

        $this->get(self::HOST, '/gestao/pedidos?tipo=contacto');
        $this->assertStringNotContainsString('/gestao/servicos/pedidos/', $this->body());
        $this->_logout();

        $this->_login('admin@caixa.example');
        $this->get(self::HOST, '/gestao/pedidos?tipo=servicos');
        $this->assertStringContainsString('/gestao/servicos/pedidos/' . $sensitiveId, $this->body());
        $this->get(self::HOST, '/gestao/servicos/pedidos/' . $sensitiveId);
        $this->assertSame(200, $this->statusCode());
    }

/**
 * "Atribuir a mim" in the list: only on the open requests nobody has, POST
 * only, never over someone else, never on a request the user may not see, and
 * back to the list with the same filters.
 *
 * @return void
 */
    public function testAssignToMe(): void {
        $service = $this->_service(['title' => 'Atestado de residência', 'slug' => 'residencia']);
        $sensitive = $this->_service(['title' => 'Atestado de situação económica', 'slug' => 'situacao-economica', 'restricted' => 1]);
        $item = $this->_inboxItem('services', $this->_apply($service));
        $sensitiveItem = $this->_inboxItem('services', $this->_apply($sensitive));
        $staffId = (int)$this->_accounts['staff@caixa.example']->id;

        $this->_login('staff@caixa.example');
        $this->get(self::HOST, '/gestao/pedidos?tipo=servicos');
        $this->assertStringContainsString('action="/gestao/pedidos/' . $item->id . '/atribuir-a-mim"', $this->body());
        $this->get(self::HOST, '/gestao/pedidos/' . $item->id . '/atribuir-a-mim');
        $this->assertSame(405, $this->statusCode());
        $this->post(self::HOST, '/gestao/pedidos/' . $sensitiveItem->id . '/atribuir-a-mim');
        $this->assertSame(404, $this->statusCode());
        $this->assertNull($this->_inboxItem('services', (int)$sensitiveItem->source_id)->assignee_id);

        $this->post(self::HOST, '/gestao/pedidos/' . $item->id . '/atribuir-a-mim', ['voltar' => 'tipo=servicos&estado=abertos']);
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('caixa.localhost/gestao/pedidos?tipo=servicos&estado=abertos', (string)$this->location());
        $this->assertSame($staffId, (int)$this->_inboxItem('services', (int)$item->source_id)->assignee_id);
        $this->get(self::HOST, '/gestao/pedidos?tipo=servicos&estado=abertos');
        $this->assertStringContainsString('Ficou responsável pelo pedido «Atestado de residência».', $this->body());
        $this->assertStringNotContainsString('/gestao/pedidos/' . $item->id . '/atribuir-a-mim', $this->body());
        $this->_logout();

        // Someone else cannot take it over from the list.
        $this->_login('admin@caixa.example');
        $this->post(self::HOST, '/gestao/pedidos/' . $item->id . '/atribuir-a-mim', ['voltar' => 'https://outro.example/']);
        $this->assertStringEndsWith('caixa.localhost/gestao/pedidos', (string)$this->location());
        $this->assertSame($staffId, (int)$this->_inboxItem('services', (int)$item->source_id)->assignee_id);
        $this->get(self::HOST, '/gestao/pedidos');
        $this->assertStringContainsString('Este pedido já tem responsável: Staff Exemplo.', $this->body());
    }

/**
 * The list and the management home with a late request: the summary, the
 * deadline of the row, the counts of the type filter, the search, and the
 * request under "Precisa da sua atenção" with the badge of the menu.
 *
 * @return void
 */
    public function testDeadlinesSearchAndDashboard(): void {
        $service = $this->_service(['title' => 'Atestado de residência', 'slug' => 'residencia']);
        $requestId = $this->_apply($service);
        $item = $this->_inboxItem('services', $requestId);
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Inbox.InboxItems')->save(['id' => $item->id, 'due_on' => date('Y-m-d', strtotime(BusinessDays::today() . ' -3 days'))]));

        $this->_login('staff@caixa.example');
        $this->get(self::HOST, '/gestao/pedidos');
        $this->assertStringContainsString('1 pedido atrasado</span>', $this->body());
        $this->assertMatchesRegularExpression('#<span class="admin-tag admin-tag-late"><svg[^>]*aria-hidden="true"[^>]*>.*?</svg>\s*Atrasado 3 dias</span>#s', $this->body());
        $this->assertStringContainsString('<tr class="is-late">', $this->body());
        $this->assertStringContainsString('aria-current="true">Todos (1)</a>', $this->body());
        $this->assertStringContainsString('>Contacto (0)</a>', $this->body());
        $this->assertStringContainsString('<span class="admin-nav-badge" aria-hidden="true">1</span>', $this->body());

        $this->get(self::HOST, '/gestao/pedidos?q=' . rawurlencode('residência'));
        $this->assertStringContainsString('/gestao/servicos/pedidos/' . $requestId, $this->body());
        $this->get(self::HOST, '/gestao/pedidos?q=hortas');
        $this->assertStringContainsString('Não há pedidos com estes filtros.', $this->body());

        $this->get(self::HOST, '/gestao');
        $this->assertMatchesRegularExpression('#class="admin-attention-group is-late">.*?Atrasado.*?>1<.*?Pedido · Serviços.*?Atestado de residência.*?Atrasado 3 dias.*?Sem responsável.*?/gestao/pedidos/' . $item->id . '/atribuir-a-mim#s', $this->body());
        $this->assertMatchesRegularExpression('#<dt>Pedidos recebidos</dt>\s*<dd><strong class="admin-week-value">1</strong>#', $this->body());
    }

/**
 * A published online service of the test tenant (identity checked in
 * person by default).
 *
 * @param array $values Values.
 * @return \Nata\ORM\Entity
 */
    private function _service(array $values): Entity {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.Services')->save($values + [
            'summary' => 'Resumo.',
            'request_mode' => 'online',
            'identity_check' => 'in_person',
            'witnesses' => 0,
            'witness_fields' => [],
            'handled_in' => 'platform',
            'restricted' => 0,
            'published' => 1,
        ]));
    }

/**
 * The fregues asks for a service (logged in, then out again).
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param array<string, string> $fields Fields besides the name.
 * @return int Id of the request.
 */
    private function _apply(Entity $service, array $fields = []): int {
        $this->_login('ana@exemplo.test');
        $this->_sendServiceRequest(self::HOST, (string)$service->slug, $fields + ['name' => 'Ana Exemplo', 'phone' => '']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertMatchesRegularExpression('#/servicos/pedidos/(\d+)$#', (string)$this->location());
        preg_match('#/servicos/pedidos/(\d+)$#', (string)$this->location(), $match);
        $this->_logout();

        return (int)$match[1];
    }

/**
 * The inbox's row of a module's row.
 *
 * @param string $type Type.
 * @param int $sourceId Module's row.
 * @return \Nata\ORM\Entity
 */
    private function _inboxItem(string $type, int $sourceId): Entity {
        $item = $this->withTenant($this->_tenant, fn () => Inbox::forSource($type, $sourceId));
        $this->assertNotNull($item);

        return $item;
    }

/**
 * Fields of the inbox's follow-up form.
 *
 * @param string $status Status.
 * @param string $assigneeId Assignee ('' for nobody).
 * @return array<string, string>
 */
    private function _followUp(string $status, string $assigneeId = ''): array {
        return [
            'status' => $status,
            'assignee_id' => $assigneeId,
            'due_on' => '',
            'external_reference' => '',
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

}
