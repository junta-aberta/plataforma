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
use App\Core\Inbox\Inbox;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Contact, suggestions and complaints through real requests: sent without an
 * account, confirmed through the emailed link, answered by the junta, the
 * answer seen by the sender; limited per IP.
 */
class ContactHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'contacto.localhost';

/**
 * Field prefix of the public form.
 *
 * @var string
 */
    private const FORM = 'contact_request__send';

/**
 * Password of the staff account.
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
 * Tenant with the requests feature, an email for the junta and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('contacto', ['email' => 'geral@contacto.example', 'phone' => '200 000 002']);
        $this->setFeatures($this->_tenant, ['requests' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@contacto.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Send, confirm, answer, read the answer.
 *
 * @return void
 */
    public function testSendConfirmAndAnswer(): void {
        $this->get(self::HOST, '/contacto');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('200 000 002', $this->body());
        $this->assertStringContainsString('href="/contacto"', $this->body());
        // As in the Ágora, only the optional field is marked, under its control.
        $this->assertMatchesRegularExpression('#<input id="' . self::FORM . '-phone"[^>]*>\s*<p class="[^"]*\bfield-optional\b[^"]*">Este campo é opcional</p>#', $this->body());
        $this->assertSame(1, substr_count($this->body(), 'Este campo é opcional'));

        $this->post(self::HOST, '/contacto', [self::FORM => $this->_message()]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/contacto/enviado', (string)$this->location());
        $this->assertNull($this->_contactRequest()->confirmed_at);
        $followPath = $this->linkInLastEmail('/contacto/acompanhar/');

        $this->_login();
        $this->get(self::HOST, '/gestao/pedidos?tipo=contacto');
        $this->assertStringNotContainsString('Horário do cemitério', $this->body());

        $this->post(self::HOST, $followPath, ['confirm' => '1']);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame('new', $this->_inboxItem()->status);
        $emails = $this->sentEmails();
        $this->assertSame('geral@contacto.example', end($emails)['to']);

        $request = $this->_contactRequest();
        $this->get(self::HOST, '/gestao/pedidos?tipo=contacto');
        $this->assertStringContainsString('Horário do cemitério', $this->body());
        $this->get(self::HOST, '/gestao/contacto/' . $request->id);
        $this->assertSame(200, $this->statusCode());
        // A message goes by email at once; a note only to the history.
        $count = count($this->sentEmails());
        $this->post(self::HOST, '/gestao/contacto/' . $request->id, ['inbox__note' => ['body' => 'Ligar também.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertCount($count, $this->sentEmails());
        $this->post(self::HOST, '/gestao/contacto/' . $request->id, ['inbox__message' => ['body' => 'O cemitério abre às 8h00.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $emails = $this->sentEmails();
        $this->assertSame('ana@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('O cemitério abre às 8h00.', end($emails)['body']);
        $this->post(self::HOST, '/gestao/contacto/' . $request->id, ['inbox__message' => ['body' => '']]);
        $this->assertSame(200, $this->statusCode());

        // The status: an email; saving again without changing it sends nothing.
        $this->post(self::HOST, '/gestao/contacto/' . $request->id, ['inbox__update' => $this->_followUp('done')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('done', $this->_inboxItem()->status);
        $emails = $this->sentEmails();
        $this->assertStringContainsString('Concluído', end($emails)['subject']);
        $count = count($this->sentEmails());
        $this->post(self::HOST, '/gestao/contacto/' . $request->id, ['inbox__update' => $this->_followUp('done')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertCount($count, $this->sentEmails());

        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, $followPath);
        $this->assertStringContainsString('O cemitério abre às 8h00.', $this->body());
        $this->assertStringNotContainsString('Ligar também', $this->body());
    }

/**
 * Messages per IP are limited.
 *
 * @return void
 */
    public function testLimitPerIp(): void {
        $this->configureServer(['Requests.limitPerIp' => ['count' => 1, 'seconds' => 3600]]);
        $this->get(self::HOST, '/contacto');
        $this->post(self::HOST, '/contacto', [self::FORM => $this->_message()]);
        $this->assertSame(303, $this->statusCode());
        $this->post(self::HOST, '/contacto', [self::FORM => $this->_message()]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Demasiadas mensagens', $this->body());
    }

/**
 * Fields of a message.
 *
 * @return array<string, string>
 */
    private function _message(): array {
        return [
            'type' => 'question',
            'subject' => 'Horário do cemitério',
            'message' => 'A que horas abre o cemitério ao domingo?',
            'name' => 'Ana',
            'email' => 'ana@exemplo.test',
            'phone' => '',
        ];
    }

/**
 * Logs in as the staff account.
 *
 * @return void
 */
    private function _login(): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@contacto.example', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

/**
 * The (last) message of the test tenant.
 *
 * @return \Nata\ORM\Entity
 */
    private function _contactRequest(): Entity {
        $request = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Requests.ContactRequests')->find()->order(['ContactRequests.id' => 'DESC'])->first());
        $this->assertNotNull($request);

        return $request;
    }

/**
 * The inbox's row of the last message.
 *
 * @return \Nata\ORM\Entity
 */
    private function _inboxItem(): Entity {
        $requestId = (int)$this->_contactRequest()->id;
        $item = $this->withTenant($this->_tenant, fn () => Inbox::forSource('requests', $requestId));
        $this->assertNotNull($item);

        return $item;
    }

/**
 * Fields of the inbox's follow-up form.
 *
 * @param string $status Status.
 * @return array<string, string>
 */
    private function _followUp(string $status): array {
        return [
            'status' => $status,
            'assignee_id' => '',
            'due_on' => '',
            'external_reference' => '',
        ];
    }

}
