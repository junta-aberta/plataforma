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
        // The markup the Observatório Português da Acessibilidade Web needs to recognise it.
        foreach (['class="mr mr-t-type"', 'class="mr mr-date"', 'class="mr mr-manual-summary"', 'class="mr mr-conformance-status"'] as $marker) {
            $this->assertStringContainsString($marker, $body, $marker);
        }
        $this->assertStringContainsString('<span class="mr mr-e-name"><span>Freguesia de Legal Teste</span></span>', $body);
        $this->assertStringContainsString('<span class="mr mr-t-desc"><span class="target-name">legal.localhost</span></span>', $body);
        $this->assertStringContainsString('<span class="conformance-output">parcialmente conforme</span>', $body);
        $this->assertMatchesRegularExpression('#<span class="mr mr-date"><span>\d{4}-\d{2}-\d{2}</span></span>#', $body);
        foreach (['I. Estado de conformidade', 'II. Elaboração da presente declaração de acessibilidade e usabilidade', 'III. Contacto e solicitação de informação relativa ao sítio Web', 'IV. Outras evidências', 'V. Denúncia de situações de discriminação'] as $number => $heading) {
            $this->assertStringContainsString('<h2 id="n' . ($number + 1) . '">' . $heading . '</h2>', $body);
        }
        $this->assertStringContainsString('<div class="mr mr-contacts"><dl><dt>Correio eletrónico:</dt><dd><a href="mailto:geral@legal.example">', $body);
        $this->assertStringNotContainsString('<ol>', $body, 'No evaluations yet.');

        $this->get(self::HOST, '/privacidade');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('Contas do balcão digital', $body);
        $this->assertStringContainsString('Ocorrências reportadas', $body);
        $this->assertStringContainsString('apagada ao fim de 7 dias', $body);
        $this->assertStringNotContainsString('Mensagens de contacto', $body, 'Disabled module.');
        $this->assertStringContainsString('Para questões sobre os seus dados, contacte a junta', $body, 'No data protection officer yet.');

        // The terms of use (the «Termos e condições» of the Ágora footer).
        $this->assertStringContainsString('<a href="/termos">Termos e condições</a>', $body);
        $this->get(self::HOST, '/termos');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('<h1 class="text-2xl-bold md:text-3xl-bold text-neutral-900">Termos e condições</h1>', $body);
        $this->assertStringContainsString('<a href="/termos" aria-current="page">Termos e condições</a>', $body);
        $this->assertStringContainsString('Freguesia de Legal Teste', $body);
        $this->assertStringContainsString('<a href="/privacidade">Política de privacidade</a>', $body);
        $this->assertStringNotContainsString('Dar e receber', $body, 'Disabled module.');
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
            'accessibility_issues' => '',
            'accessibility_seal' => 'prata',
            'accessibility_evidence' => 'Testes com o NVDA.',
            'automatic_date' => '2026-11-28',
            'automatic_report_url' => 'https://relatorios.example/automatico',
            'automatic_report_title' => '',
            'automatic_tool' => 'AccessMonitor',
            'automatic_pages' => '12',
            'automatic_summary' => 'Sem erros de nível A.',
            'manual_date' => '2026-11-30',
            'manual_report_url' => '',
            'manual_report_title' => '',
            'manual_pages' => '8',
            'manual_summary' => 'Sem bloqueios.',
            'privacy_dpo_name' => 'EPD da freguesia',
            'privacy_dpo_email' => 'epd@legal.example',
            'privacy_notes' => 'O edifício tem videovigilância.',
            'complaints_book_url' => 'http://inseguro.example',
        ];
        $this->post(self::HOST, '/gestao/informacao', [self::FORM => $fields]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('começado por https://', $this->body());

        // An evaluation without the link to its report is refused (the Observatório ignores it).
        $this->post(self::HOST, '/gestao/informacao', [self::FORM => ['complaints_book_url' => 'https://reclamacoes.example/legal'] + $fields]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Indique a ligação para o relatório', $this->body());

        $this->post(self::HOST, '/gestao/informacao', [self::FORM => ['complaints_book_url' => 'https://reclamacoes.example/legal', 'manual_report_url' => '/documentos'] + $fields]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<a href="https://reclamacoes.example/legal" rel="noopener noreferrer">Livro de reclamações</a>', $this->body());
        $this->get(self::HOST, '/acessibilidade');
        $body = $this->body();
        $this->assertStringContainsString('<span class="conformance-output">plenamente conforme</span>', $body);
        $this->assertStringContainsString('<span class="mr mr-date"><span>2026-11-30</span></span>', $body);
        $this->assertStringContainsString('<div class="mr mr-automatic-summary"><ol><li>(2026-11-28). Relatório: <a href="https://relatorios.example/automatico">Relatório da avaliação automática</a><ul><li>Ferramenta utilizada: AccessMonitor</li><li>Amostra: 12 páginas.</li><li>Principais resultados (sumário): Sem erros de nível A.</li></ul></li></ol></div>', $body);
        $this->assertStringContainsString('<div class="mr mr-manual-summary"><ol><li>(2026-11-30). Relatório: <a href="/documentos">', $body);
        $this->assertStringContainsString('<span class="mr mr-seal">prata</span>', $body);
        $this->assertStringContainsString('<span id="accstmnt_additional_evidence_summary">Testes com o NVDA.</span>', $body);
        $this->assertStringNotContainsString('Conteúdo não acessível', $body);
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
