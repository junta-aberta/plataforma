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
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * "Informação" of the footer through real requests: the accessibility statement
 * and the privacy policy generated for each tenant, their data edited by the
 * junta admin, and the complaints book shown only with a link.
 */
class LegalPagesHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'legal.localhost';

/**
 * Field prefix of the form.
 *
 * @var string
 */
    private const FORM = 'tenant__information';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with contacts and some modules.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('legal', ['name' => 'Freguesia de Legal Teste', 'email' => 'geral@legal.example', 'phone' => '200 000 000', 'address' => 'Largo, 1']);
        $this->setFeatures($this->_tenant, ['issues' => true, 'requests' => false]);
    }

/**
 * The statement names the tenant and its site, the status (partial by
 * default) and the contacts; the policy lists the treatments of the core and
 * of the enabled modules only. Both are in the footer of every page; the
 * complaints book only with a link.
 *
 * @return void
 */
    public function testGeneratedPages(): void {
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<a href="/acessibilidade">Declaração de acessibilidade</a>', $this->body());
        $this->assertStringContainsString('<a href="/privacidade">Política de privacidade</a>', $this->body());
        $this->assertStringNotContainsString('Livro de reclamações', $this->body());

        $this->get(self::HOST, '/acessibilidade');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('A Freguesia de Legal Teste compromete-se a tornar o seu sítio web <strong>legal.localhost</strong> acessível', $body);
        $this->assertStringContainsString('<strong>parcialmente conforme</strong>', $body);
        foreach (['I. Estado de conformidade', 'II. Elaboração da presente declaração', 'III. Contacto e solicitação de informação relativa ao sítio web', 'IV. Denúncia de situações de discriminação'] as $heading) {
            $this->assertStringContainsString('<h2>' . $heading . '</h2>', $body);
        }
        $this->assertStringContainsString('href="mailto:geral@legal.example"', $body);

        $this->get(self::HOST, '/privacidade');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('Contas do balcão digital', $body);
        $this->assertStringContainsString('Ocorrências reportadas', $body);
        $this->assertStringContainsString('apagada ao fim de 7 dias', $body);
        $this->assertStringNotContainsString('Mensagens de contacto', $body, 'Disabled module.');
        $this->assertStringContainsString('Para questões sobre os seus dados, contacte a junta', $body, 'No data protection officer yet.');
    }

/**
 * The junta admin edits the data; a staff account cannot; an invalid link is
 * refused.
 *
 * @return void
 */
    public function testManagement(): void {
        $this->_account('admin@legal.example', Roles::JUNTA_ADMIN);
        $this->_account('staff@legal.example', Roles::STAFF);

        $this->_login('staff@legal.example');
        $this->get(self::HOST, '/gestao/informacao');
        $this->assertSame(403, $this->statusCode());

        $this->_login('admin@legal.example');
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('href="/gestao/informacao"', $this->body());
        $this->get(self::HOST, '/gestao/informacao');
        $fields = [
            'accessibility_status' => 'full',
            'accessibility_evaluated_on' => '2026-11-30',
            'accessibility_method' => 'Avaliação manual.',
            'accessibility_issues' => '',
            'privacy_dpo_name' => 'EPD da freguesia',
            'privacy_dpo_email' => 'epd@legal.example',
            'privacy_notes' => 'O edifício tem videovigilância.',
            'complaints_book_url' => 'http://inseguro.example',
        ];
        $this->post(self::HOST, '/gestao/informacao', [self::FORM => $fields]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('começado por https://', $this->body());

        $this->post(self::HOST, '/gestao/informacao', [self::FORM => ['complaints_book_url' => 'https://reclamacoes.example/legal'] + $fields]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<a href="https://reclamacoes.example/legal" rel="noopener noreferrer">Livro de reclamações</a>', $this->body());
        $this->get(self::HOST, '/acessibilidade');
        $this->assertStringContainsString('<strong>plenamente conforme</strong>', $this->body());
        $this->assertStringContainsString('30 de novembro de 2026', $this->body());
        $this->assertStringNotContainsString('Conteúdo não acessível', $this->body());
        $this->get(self::HOST, '/privacidade');
        $this->assertStringContainsString('href="mailto:epd@legal.example"', $this->body());
        $this->assertStringContainsString('O edifício tem videovigilância.', $this->body());
    }

/**
 * Creates an account of the test tenant with a role.
 *
 * @param string $email Email.
 * @param string $role Role.
 * @return void
 */
    private function _account(string $email, string $role): void {
        $this->withTenant($this->_tenant, function () use ($email, $role) {
            $account = TableRegistry::get('Auth.Users')->save(['email' => $email, 'name' => 'Conta', 'password_hash' => password_hash('uma frase longa de teste', PASSWORD_DEFAULT), 'active' => 1]);
            Roles::assign((int)$account->id, $role, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Logs in with an account of the test tenant.
 *
 * @param string $email Email.
 * @return void
 */
    private function _login(string $email): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => 'uma frase longa de teste']]);
    }

}
