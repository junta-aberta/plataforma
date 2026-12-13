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
 * The register of the correspondence through real requests: incoming
 * entries numbered per year with the scanned document (served only to the
 * management), the reply that answers one, the deadlines on the list and on
 * the dashboard, handled, the search by number and words, the export;
 * another freguesia's entry out of reach, a fregues refused, 404 with the
 * feature off.
 */
class CorrespondenceHttpTest extends HttpTestCase {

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
    private const HOST = 'correio.localhost';

/**
 * Host of the other freguesia.
 *
 * @var string
 */
    private const OTHER_HOST = 'outro-correio.localhost';

/**
 * Name of the form.
 *
 * @var string
 */
    private const FORM = 'correspondence_entry__main';

/**
 * The freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * The other freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_otherTenant;

/**
 * Two freguesias with the feature, each with a staff account and a fregues.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('correio', ['domain' => self::HOST]);
        $this->_otherTenant = $this->createTenant('outro-correio', ['domain' => self::OTHER_HOST]);
        foreach ([$this->_tenant, $this->_otherTenant] as $tenant) {
            $this->setFeatures($tenant, ['correspondence' => true]);
            $this->_account($tenant, 'balcao@correio.example', Roles::STAFF);
            $this->_account($tenant, 'fregues@correio.example', Roles::FREGUES);
        }
    }

/**
 * Two incoming entries (E-1, E-2) and the reply to the first (S-1); the
 * deadlines; handled; the document; the search and the export.
 *
 * @return void
 */
    public function testRegisterReplyDeadlinesAndExport(): void {
        $today = new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon'));
        $year = $today->format('Y');
        $this->_login(self::HOST, 'balcao@correio.example');
        $this->get(self::HOST, '/gestao/correspondencia/nova');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Registar uma entrada', $this->body());

        $this->postMultipart(self::HOST, '/gestao/correspondencia/nova', [self::FORM => [
            'entry_on' => $today->format('Y-m-d'),
            'medium' => 'registered',
            'party' => 'Câmara Municipal de Exemplo',
            'party_reference' => 'Of. 123/DAG',
            'subject' => 'Pedido de parecer sobre a toponímia',
            'due_on' => $today->modify('-1 day')->format('Y-m-d'),
        ]], ['document' => [['name' => 'oficio.pdf', 'type' => 'application/pdf', 'content' => "%PDF-1.4\n%" . str_repeat('x', 900) . "\n%%EOF\n"]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $first = $this->_entry('Pedido de parecer sobre a toponímia');
        $this->assertStringEndsWith('/gestao/correspondencia/' . $first->id, (string)$this->location());
        $this->get(self::HOST, '/gestao/correspondencia/' . $first->id);
        $this->assertStringContainsString('Entrada registada com o número E-1/' . $year, $this->body());
        $this->assertNotNull($first->file_id);
        preg_match('#/ficheiros/([0-9a-f-]{36})#', $this->body(), $match);
        $this->assertNotEmpty($match);
        $this->get(self::HOST, '/ficheiros/' . $match[1]);
        $this->assertSame(200, $this->statusCode(), 'The management sees the document.');

        $this->post(self::HOST, '/gestao/correspondencia/nova', [self::FORM => ['entry_on' => $today->format('Y-m-d'), 'medium' => 'email', 'party' => 'Associação Recreativa', 'subject' => 'Convite para a festa', 'document' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(2, (int)$this->_entry('Convite para a festa')->number);

        $this->get(self::HOST, '/gestao/correspondencia/nova?resposta=' . $first->id);
        $this->assertStringContainsString('Registar uma saída', $this->body());
        $this->assertStringContainsString('value="Câmara Municipal de Exemplo"', $this->body());
        $this->post(self::HOST, '/gestao/correspondencia/nova?resposta=' . $first->id, [self::FORM => ['entry_on' => $today->format('Y-m-d'), 'medium' => 'post', 'party' => 'Câmara Municipal de Exemplo', 'subject' => 'Parecer sobre a toponímia', 'reply_to_id' => (string)$first->id, 'document' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $reply = $this->_entry('Parecer sobre a toponímia');
        $this->assertSame('out', (string)$reply->direction);
        $this->assertSame(1, (int)$reply->number);
        $this->assertNull($reply->due_on);
        $this->get(self::HOST, '/gestao/correspondencia/' . $first->id);
        $this->assertStringContainsString('S-1/' . $year, $this->body());

        $this->get(self::HOST, '/gestao/correspondencia?estado=por-tratar');
        $this->assertStringContainsString('Por tratar (2)', $this->body());
        $this->assertStringContainsString('Passou a', $this->body());
        $this->get(self::HOST, '/gestao');
        $this->assertMatchesRegularExpression('#Correspondência · E-\d+/' . $year . '.*?Pedido de parecer sobre a toponímia#s', $this->body());

        $this->post(self::HOST, '/gestao/correspondencia/' . $first->id, [self::FORM => ['entry_on' => $today->format('Y-m-d'), 'medium' => 'registered', 'party' => 'Câmara Municipal de Exemplo', 'subject' => 'Pedido de parecer sobre a toponímia', 'due_on' => $today->modify('-1 day')->format('Y-m-d'), 'done' => ['1'], 'document' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertNotNull($this->_entry('Pedido de parecer sobre a toponímia')->done_on);
        $this->assertSame(1, (int)$this->_entry('Pedido de parecer sobre a toponímia')->number, 'The number never changes.');
        $this->get(self::HOST, '/gestao/correspondencia?estado=por-tratar');
        $this->assertStringContainsString('Por tratar (1)', $this->body());

        $this->get(self::HOST, '/gestao/correspondencia?q=' . rawurlencode('E-2/' . $year));
        $this->assertStringContainsString('Convite para a festa', $this->body());
        $this->assertStringNotContainsString('toponímia', $this->body());
        $this->get(self::HOST, '/gestao/correspondencia?q=topon%C3%ADmia&tipo=saidas');
        $this->assertStringContainsString('Parecer sobre a toponímia', $this->body());
        $this->assertStringNotContainsString('Convite para a festa', $this->body());

        $this->get(self::HOST, '/gestao/correspondencia/exportar?ano=' . $year);
        $this->assertSame(200, $this->statusCode());
        $csv = $this->body();
        $this->assertStringStartsWith("\u{FEFF}Número;Tipo;", $csv);
        $this->assertStringContainsString('S-1/' . $year . ';Saída;', $csv);
        $this->assertStringContainsString(';E-1/' . $year . ';', $csv, 'The entry it answers.');

        $this->_cookies = [];
        $this->get(self::HOST, '/ficheiros/' . $match[1]);
        $this->assertNotSame(200, $this->statusCode(), 'Not without a session.');
    }

/**
 * Another freguesia's entry out of reach; a fregues refused; 404 with the
 * feature off.
 *
 * @return void
 */
    public function testIsolationRolesAndFeature(): void {
        $id = (int)$this->withTenant($this->_tenant, fn () => TableRegistry::get('Correspondence.CorrespondenceEntries')->save([
            'direction' => 'in', 'year' => 2026, 'number' => 1, 'entry_on' => '2026-12-01', 'medium' => 'post', 'party' => 'Remetente', 'subject' => 'Assunto reservado',
        ])->id);
        $this->_login(self::OTHER_HOST, 'balcao@correio.example');
        $this->get(self::OTHER_HOST, '/gestao/correspondencia/' . $id);
        $this->assertSame(404, $this->statusCode());
        $this->get(self::OTHER_HOST, '/gestao/correspondencia');
        $this->assertStringNotContainsString('Assunto reservado', $this->body());

        $this->_login(self::HOST, 'fregues@correio.example');
        $this->get(self::HOST, '/gestao/correspondencia');
        $this->assertSame(403, $this->statusCode());

        $this->setFeatures($this->_otherTenant, ['correspondence' => false]);
        $this->_login(self::OTHER_HOST, 'balcao@correio.example');
        $this->get(self::OTHER_HOST, '/gestao/correspondencia');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The entry of a subject.
 *
 * @param string $subject Subject.
 * @return \Nata\ORM\Entity
 */
    private function _entry(string $subject) {
        $entry = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Correspondence.CorrespondenceEntries')->find()->andWhere(['CorrespondenceEntries.subject' => $subject])->first());
        $this->assertNotNull($entry, $subject);

        return $entry;
    }

/**
 * Logs in.
 *
 * @param string $host Host.
 * @param string $email Account.
 * @return void
 */
    private function _login(string $host, string $email): void {
        $this->_cookies = [];
        $this->get($host, '/entrar');
        $this->post($host, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), 'Login on ' . $host);
    }

/**
 * Creates an account with a role.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param string $email Email.
 * @param string $role Role.
 * @return void
 */
    private function _account(Tenant $tenant, string $email, string $role): void {
        $this->withTenant($tenant, function () use ($email, $role): void {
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
