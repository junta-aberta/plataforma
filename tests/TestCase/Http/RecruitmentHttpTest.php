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
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Recruitment through real requests: a procedure created with its notice,
 * the next documents added one at a time, the public list (open first) and
 * page with the documents, the files public only while it is published, a
 * fregues refused in the management, 404 with the feature off.
 */
class RecruitmentHttpTest extends HttpTestCase {

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Host of the freguesia.
 *
 * @var string
 */
    private const HOST = 'recrutamento.localhost';

/**
 * Name of the form.
 *
 * @var string
 */
    private const FORM = 'recruitment_procedure__main';

/**
 * The freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * A freguesia with the feature, a staff account and a fregues.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('recrutamento', ['domain' => self::HOST]);
        $this->setFeatures($this->_tenant, ['recruitment' => true]);
        $this->_account('balcao@recrutamento.example', Roles::STAFF);
        $this->_account('fregues@recrutamento.example', Roles::FREGUES);
    }

/**
 * The procedure with its notice, then the list of the candidates; on the
 * site while published, with its documents; hidden as a draft.
 *
 * @return void
 */
    public function testProcedureWithDocumentsOnTheSite(): void {
        $today = new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon'));
        $this->_login('balcao@recrutamento.example');
        $this->get(self::HOST, '/gestao/recrutamento/novo');
        $this->assertSame(200, $this->statusCode());

        $this->post(self::HOST, '/gestao/recrutamento/novo', [self::FORM => [
            'title' => 'Assistente operacional',
            'positions' => '2',
            'employment' => 'indefinite',
            'applications_from' => $today->format('Y-m-d'),
            'applications_until' => $today->modify('-1 day')->format('Y-m-d'),
            'stage' => 'in_progress',
            'published' => ['1'],
            'document' => '',
        ]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('O fim das candidaturas tem de ser depois do início.', $this->body());

        $this->postMultipart(self::HOST, '/gestao/recrutamento/novo', [self::FORM => [
            'title' => 'Assistente operacional',
            'positions' => '2',
            'employment' => 'indefinite',
            'reference' => 'Aviso n.º 1/2026',
            'applications_from' => $today->format('Y-m-d'),
            'applications_until' => $today->modify('+10 days')->format('Y-m-d'),
            'summary' => 'Limpeza das ruas.',
            'stage' => 'in_progress',
            'published' => ['1'],
            'document_kind' => 'notice',
            'document_on' => $today->format('Y-m-d'),
        ]], ['document' => [['name' => 'aviso.pdf', 'type' => 'application/pdf', 'content' => $this->_pdf()]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $procedure = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Recruitment.RecruitmentProcedures')->find()->first());
        $this->assertSame('assistente-operacional', (string)$procedure->slug);
        $this->assertStringEndsWith('/gestao/recrutamento/' . $procedure->id . '/editar', (string)$this->location());

        $this->postMultipart(self::HOST, '/gestao/recrutamento/' . $procedure->id . '/editar', [self::FORM => [
            'title' => 'Assistente operacional',
            'positions' => '2',
            'employment' => 'indefinite',
            'applications_from' => $today->format('Y-m-d'),
            'applications_until' => $today->modify('+10 days')->format('Y-m-d'),
            'stage' => 'in_progress',
            'published' => ['1'],
            'document_kind' => 'admitted',
            'document_title' => '',
            'document_on' => $today->format('Y-m-d'),
        ]], ['document' => [['name' => 'lista.pdf', 'type' => 'application/pdf', 'content' => $this->_pdf()]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->_cookies = [];
        $this->get(self::HOST, '/recrutamento');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Candidaturas abertas até', $this->body());
        $this->assertStringContainsString('/recrutamento/assistente-operacional', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('A junta tem procedimentos concursais com candidaturas abertas.', $this->body(), 'The open procedures are in «Encontre também» on the home page.');

        $this->get(self::HOST, '/recrutamento/assistente-operacional');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Aviso de abertura', $this->body());
        $this->assertStringContainsString('Lista de candidatos admitidos e excluídos', $this->body());
        $this->assertSame(2, preg_match_all('#/ficheiros/([0-9a-f-]{36})#', $this->body(), $matches));
        $this->get(self::HOST, '/ficheiros/' . $matches[1][0]);
        $this->assertSame(200, $this->statusCode(), 'The documents of a published procedure are public.');

        $this->get(self::HOST, '/pesquisa?q=' . rawurlencode('assistente operacional'));
        $this->assertStringContainsString('Procedimento concursal: Assistente operacional', $this->body());

        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Recruitment.RecruitmentProcedures')->updateAll(['published' => 0], ['id' => (int)$procedure->id]));
        $this->get(self::HOST, '/recrutamento/assistente-operacional');
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/ficheiros/' . $matches[1][0]);
        $this->assertNotSame(200, $this->statusCode(), 'A draft keeps its documents private.');

        $this->_login('balcao@recrutamento.example');
        $this->get(self::HOST, '/ficheiros/' . $matches[1][0]);
        $this->assertSame(200, $this->statusCode(), 'The management still sees them.');
        $this->get(self::HOST, '/gestao/recrutamento/' . $procedure->id . '/editar');
        preg_match('#/gestao/recrutamento/documentos/([0-9]+)/apagar#', $this->body(), $match);
        $this->assertNotEmpty($match);
        $this->post(self::HOST, '/gestao/recrutamento/documentos/' . $match[1] . '/apagar', []);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(1, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Recruitment.RecruitmentFiles')->find()->count()));
    }

/**
 * A fregues is refused in the management; without the feature, 404.
 *
 * @return void
 */
    public function testAccess(): void {
        $this->_login('fregues@recrutamento.example');
        $this->get(self::HOST, '/gestao/recrutamento');
        $this->assertSame(403, $this->statusCode());

        $this->setFeatures($this->_tenant, ['recruitment' => false]);
        $this->get(self::HOST, '/recrutamento');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * A small PDF.
 *
 * @return string
 */
    private function _pdf(): string {
        return "%PDF-1.4\n%" . str_repeat('x', 900) . "\n%%EOF\n";
    }

/**
 * Logs in an account of the freguesia.
 *
 * @param string $email Email.
 * @return void
 */
    private function _login(string $email): void {
        $this->_cookies = [];
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), 'Login');
    }

/**
 * An active account of the freguesia with a role.
 *
 * @param string $email Email.
 * @param string $role Role.
 * @return void
 */
    private function _account(string $email, string $role): void {
        $this->withTenant($this->_tenant, function () use ($email, $role): void {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Conta de teste',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, $role, Actor::console(new ConsoleCommand()));
        });
    }

}
