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
 * Community gardens through real requests: a garden with plots made in the
 * management area, shown on the site; two applications confirmed by the
 * emailed link, in the waiting list by order; a plot given to the first (which
 * moves the second up), released, and the notice to the holders.
 */
class AllotmentsHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'hortas.localhost';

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
 * Tenant with the allotments feature and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('hortas', ['email' => 'geral@hortas.example']);
        $this->setFeatures($this->_tenant, ['allotments' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@hortas.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Garden, plots, applications, waiting list, assignment, release, notice.
 *
 * @return void
 */
    public function testGardenAndWaitingList(): void {
        $this->_login();
        $this->get(self::HOST, '/gestao/hortas/nova');
        $this->assertSame(200, $this->statusCode());
        $this->post(self::HOST, '/gestao/hortas/nova', ['garden__main' => [
            'name' => 'Hortas do Rio',
            'address' => 'Quinta do Rio',
            'description' => 'Doze talhões com água.',
            'rules' => 'Só agricultura biológica.',
            'watering' => "Ímpares às segundas.\nPares às terças.",
            'fee' => '15 € por ano',
            'applications_open' => '1',
            'published' => '1',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $garden = $this->_row('Allotments.AllotmentGardens');

        $this->get(self::HOST, '/gestao/hortas/' . $garden->id . '/talhoes/novos');
        $this->post(self::HOST, '/gestao/hortas/' . $garden->id . '/talhoes/novos', ['allotment_plot__main' => [
            'plots' => "1; 50 m²\n2; 50\n2; repetido",
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(2, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Allotments.AllotmentPlots')->find()->count()));

        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, '/hortas');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Hortas do Rio', $this->body());
        $this->assertStringContainsString('2 livres', $this->body());
        $this->assertStringContainsString('Pares às terças.', $this->body());
        $this->assertStringContainsString('Só agricultura biológica.', $this->body());

        $first = $this->_apply($garden, 'Maria Fictícia', 'maria@exemplo.test');
        $second = $this->_apply($garden, 'João Fictício', 'joao@exemplo.test');
        $this->get(self::HOST, $second['path']);
        $this->assertStringContainsString('Está em 2.º lugar na lista de espera.', $this->body());

        // The first gets plot 2: done, emailed, and the second moves up.
        $this->_login();
        $this->get(self::HOST, '/gestao/hortas/' . $garden->id);
        $this->assertStringContainsString('Maria Fictícia', $this->body());
        $this->get(self::HOST, '/gestao/hortas/candidaturas/' . $first['id']);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Está em 1.º lugar', $this->body());
        $plot = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Allotments.AllotmentPlots')->find()->where(['AllotmentPlots.code' => '2'])->first());
        $this->post(self::HOST, '/gestao/hortas/candidaturas/' . $first['id'] . '/talhao', ['plot_id' => (string)$plot->id]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('done', $this->withTenant($this->_tenant, fn () => Inbox::forSource('allotments', $first['id']))->status);
        $emails = $this->sentEmails();
        $this->assertSame('maria@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('talhão 2', end($emails)['body']);

        // The plot is taken: the second cannot have it.
        $this->post(self::HOST, '/gestao/hortas/candidaturas/' . $second['id'] . '/talhao', ['plot_id' => (string)$plot->id]);
        $this->assertNull($this->withTenant($this->_tenant, fn () => TableRegistry::get('Allotments.AllotmentApplications')->get($second['id']))->plot_id);

        $this->get(self::HOST, '/gestao/hortas/' . $garden->id . '/aviso');
        $this->post(self::HOST, '/gestao/hortas/' . $garden->id . '/aviso', ['allotment_notice__main' => [
            'subject' => 'Corte de água',
            'message' => 'Na quinta-feira não há água na horta.',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $emails = $this->sentEmails();
        $this->assertSame('maria@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('não há água', end($emails)['body']);

        $this->post(self::HOST, '/gestao/hortas/candidaturas/' . $first['id'] . '/libertar', []);
        $this->assertSame(303, $this->statusCode());
        $this->assertNotNull($this->withTenant($this->_tenant, fn () => TableRegistry::get('Allotments.AllotmentApplications')->get($first['id']))->released_on);

        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, $second['path']);
        $this->assertStringContainsString('Está em 1.º lugar na lista de espera.', $this->body());
        $this->get(self::HOST, $first['path']);
        $this->assertStringContainsString('Teve o talhão 2', $this->body());
        $this->get(self::HOST, '/hortas');
        $this->assertStringContainsString('2 livres', $this->body());
    }

/**
 * Without any garden accepting applications there is no form.
 *
 * @return void
 */
    public function testClosedApplications(): void {
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Allotments.AllotmentGardens')->save([
            'name' => 'Hortas Fechadas',
            'applications_open' => 0,
            'published' => 1,
        ]));
        $this->get(self::HOST, '/hortas');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('candidaturas fechadas', $this->body());
        $this->assertStringNotContainsString('Entrar na lista de espera', $this->body());
    }

/**
 * Applies and confirms through the emailed link.
 *
 * @param \Nata\ORM\Entity $garden Garden.
 * @param string $name Name.
 * @param string $email Email.
 * @return array{id: int, path: string}
 */
    private function _apply(Entity $garden, string $name, string $email): array {
        $this->get(self::HOST, '/hortas');
        $this->post(self::HOST, '/hortas', ['allotment_application__main' => [
            'garden_id' => (string)$garden->id,
            'name' => $name,
            'email' => $email,
            'phone' => '',
            'address' => 'Rua Fictícia, 1',
            'motivation' => '',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/hortas/enviada', (string)$this->location());
        $path = $this->linkInLastEmail('/hortas/acompanhar/');
        $this->post(self::HOST, $path, ['confirm' => '1']);
        $this->assertSame(303, $this->statusCode());

        return ['id' => (int)$this->_row('Allotments.AllotmentApplications')->id, 'path' => $path];
    }

/**
 * Login of the staff account.
 *
 * @return void
 */
    private function _login(): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@hortas.example', 'password' => self::PASSWORD]]);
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
