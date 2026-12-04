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
 * Fairs and markets through real requests: a market with a day and stalls
 * made in the management area, shown on the site; a vendor's application
 * confirmed by the emailed link, followed up in the inbox and accepted with a
 * stall; the notice to the accepted vendors.
 */
class MarketsHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'feiras.localhost';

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
 * Tenant with the markets feature and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('feiras', ['email' => 'geral@feiras.example']);
        $this->setFeatures($this->_tenant, ['markets' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@feiras.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Market, day, stalls, site, application, confirmation, stall, notice.
 *
 * @return void
 */
    public function testMarketAndApplication(): void {
        $this->_login();
        $this->get(self::HOST, '/gestao/feiras/nova');
        $this->assertSame(200, $this->statusCode());
        $this->post(self::HOST, '/gestao/feiras/nova', ['market__main' => [
            'name' => 'Feira de Produtores',
            'summary' => 'Fruta e legumes de quem os produz.',
            'description' => 'Só produtos de produção própria.',
            'place' => 'Largo da Igreja',
            'schedule' => 'Último sábado de cada mês',
            'fee' => '5,00 € por dia',
            'applications_open' => '1',
            'applications_until' => '',
            'published' => '1',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $market = $this->_row('Markets.Markets');
        $this->assertSame('feira-de-produtores', $market->slug);
        $this->assertStringEndsWith('/gestao/feiras/' . $market->id, (string)$this->location());

        $day = gmdate('Y-m-d', time() + 10 * 86400);
        $this->get(self::HOST, '/gestao/feiras/' . $market->id . '/datas/nova');
        $this->post(self::HOST, '/gestao/feiras/' . $market->id . '/datas/nova', ['market_date__main' => [
            'starts_at' => $day . 'T13:00',
            'ends_at' => $day . 'T08:00',
            'notes' => '',
        ]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('O fim tem de ser depois do início.', $this->body());
        $this->post(self::HOST, '/gestao/feiras/' . $market->id . '/datas/nova', ['market_date__main' => [
            'starts_at' => $day . 'T08:00',
            'ends_at' => $day . 'T13:00',
            'notes' => 'Edição de Natal',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/gestao/feiras/' . $market->id . '/bancas/novas');
        $this->post(self::HOST, '/gestao/feiras/' . $market->id . '/bancas/novas', ['market_stall__main' => [
            'stalls' => "A1; 3 × 3 m\nA2; 3 × 3 m\n\nA1; repetida",
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(2, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Markets.MarketStalls')->find()->count()));

        // The site: the list, the page with the day and the form.
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, '/feiras');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Feira de Produtores', $this->body());
        $this->assertStringContainsString('Candidaturas abertas', $this->body());
        $this->get(self::HOST, '/feiras/feira-de-produtores');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Edição de Natal', $this->body());
        $this->assertStringContainsString('Candidatar-se a uma banca', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('href="/feiras/feira-de-produtores"', $this->body());

        $this->post(self::HOST, '/feiras/feira-de-produtores', ['market_application__main' => [
            'name' => 'Rui Fictício',
            'business_name' => 'Horta do Rui',
            'email' => 'rui@exemplo.test',
            'phone' => '',
            'tax_number' => '',
            'product' => 'produce',
            'description' => 'Legumes da época.',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/feiras/enviada', (string)$this->location());
        $application = $this->_row('Markets.MarketApplications');
        $this->assertNull($application->confirmed_at);
        $this->assertNull($this->withTenant($this->_tenant, fn () => Inbox::forSource('markets', (int)$application->id)));

        $followPath = $this->linkInLastEmail('/feiras/acompanhar/');
        $this->get(self::HOST, $followPath);
        $this->assertStringContainsString('Confirmar a candidatura', $this->body());
        $this->post(self::HOST, $followPath, ['confirm' => '1']);
        $this->assertSame(303, $this->statusCode());
        $item = $this->withTenant($this->_tenant, fn () => Inbox::forSource('markets', (int)$application->id));
        $this->assertNotNull($item);
        $this->assertSame('new', $item->status);
        $emails = $this->sentEmails();
        $this->assertSame('geral@feiras.example', end($emails)['to']);

        // The junta gives it a stall: accepted, and the vendor is told.
        $this->_login();
        $this->get(self::HOST, '/gestao/pedidos?tipo=feiras');
        $this->assertStringContainsString('Feira de Produtores', $this->body());
        $this->get(self::HOST, '/gestao/feiras/candidaturas/' . $application->id);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Horta do Rui', $this->body());
        $stall = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Markets.MarketStalls')->find()->where(['MarketStalls.code' => 'A2'])->first());
        $this->post(self::HOST, '/gestao/feiras/candidaturas/' . $application->id . '/banca', ['stall_id' => (string)$stall->id]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $item = $this->withTenant($this->_tenant, fn () => Inbox::forSource('markets', (int)$application->id));
        $this->assertSame('done', $item->status);
        $emails = $this->sentEmails();
        $this->assertSame('rui@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('banca A2', end($emails)['body']);

        $this->get(self::HOST, '/gestao/feiras/' . $market->id);
        $this->assertStringContainsString('Rui Fictício', $this->body());

        // A stall with a vendor is not deleted.
        $this->get(self::HOST, '/gestao/feiras/bancas/' . $stall->id . '/apagar');
        $this->assertSame(303, $this->statusCode());

        $this->get(self::HOST, '/gestao/feiras/' . $market->id . '/aviso');
        $this->post(self::HOST, '/gestao/feiras/' . $market->id . '/aviso', ['market_notice__main' => [
            'subject' => 'A feira muda de local',
            'message' => "Por causa das obras, a feira de sábado é no Largo do Mercado.\n\nO horário mantém-se.",
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $emails = $this->sentEmails();
        $this->assertSame('rui@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('Largo do Mercado', end($emails)['body']);

        // A market with applications is not deleted.
        $this->get(self::HOST, '/gestao/feiras/' . $market->id . '/apagar');
        $this->assertSame(303, $this->statusCode());

        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, $followPath);
        $this->assertStringContainsString('A2', $this->body());
    }

/**
 * Closed applications: no form, and a POST is not accepted.
 *
 * @return void
 */
    public function testClosedApplications(): void {
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Markets.Markets')->save([
            'slug' => 'velharias',
            'name' => 'Velharias',
            'summary' => 'Antiguidades.',
            'applications_open' => 1,
            'applications_until' => gmdate('Y-m-d', time() - 3 * 86400),
            'published' => 1,
        ]));
        $this->get(self::HOST, '/feiras/velharias');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringNotContainsString('Candidatar-se a uma banca', $this->body());
        $this->post(self::HOST, '/feiras/velharias', ['market_application__main' => ['name' => 'X', 'email' => 'x@exemplo.test', 'product' => 'antiques', 'description' => 'X']]);
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Markets.MarketApplications')->find()->count()));

        $this->get(self::HOST, '/feiras/nao-existe');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Login of the staff account.
 *
 * @return void
 */
    private function _login(): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@feiras.example', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

/**
 * The last row of a table of the tenant.
 *
 * @param string $table Table.
 * @return \Nata\ORM\Entity
 */
    private function _row(string $table): Entity {
        $alias = substr($table, strpos($table, '.') + 1);
        $row = $this->withTenant($this->_tenant, fn () => TableRegistry::get($table)->find()->order([$alias . '.id' => 'DESC'])->first());
        $this->assertNotNull($row);

        return $row;
    }

}
