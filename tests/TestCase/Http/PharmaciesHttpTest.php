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
 * Pharmacies on duty through real requests: without a shift today the page
 * points to the published schedule; a pharmacy and today's shift put it on
 * the page and on the home page; a last day before the first is refused; the
 * pharmacy is deleted with its shifts.
 */
class PharmaciesHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'farmacias.localhost';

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
 * Tenant with the pharmacies feature and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('farmacias');
        $this->setFeatures($this->_tenant, ['pharmacies' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@farmacias.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Source, pharmacy, shift, page, home page, deletion.
 *
 * @return void
 */
    public function testDutyPharmacy(): void {
        $today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon')))->format('Y-m-d');
        $nextWeek = (new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon')))->modify('+6 days')->format('Y-m-d');

        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@farmacias.example', 'password' => self::PASSWORD]]);
        $this->get(self::HOST, '/gestao/farmacias/origem');
        $this->post(self::HOST, '/gestao/farmacias/origem', ['pharmacy_settings__main' => ['source_name' => 'Escala da entidade fictícia', 'source_url' => 'https://escala.example/turnos']]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        // A shift needs a pharmacy first.
        $this->get(self::HOST, '/gestao/farmacias/turnos/novo');
        $this->assertSame(303, $this->statusCode());

        $this->get(self::HOST, '/gestao/farmacias/nova');
        $this->post(self::HOST, '/gestao/farmacias/nova', ['pharmacy__main' => ['name' => 'Farmácia do Largo', 'address' => 'Largo da Igreja, 3', 'phone' => '210 000 123', 'opening_hours' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $pharmacy = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Pharmacies.Pharmacies')->find()->first());

        $this->get(self::HOST, '/gestao/farmacias/turnos/novo');
        $this->post(self::HOST, '/gestao/farmacias/turnos/novo', ['pharmacy_shift__main' => ['pharmacy_id' => (string)$pharmacy->id, 'starts_on' => $nextWeek, 'ends_on' => $today, 'notes' => '']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('O último dia não pode ser antes do primeiro.', $this->body());

        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, '/farmacias');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('ainda não tem a farmácia de serviço de hoje', $this->body());
        $this->assertStringContainsString('https://escala.example/turnos', $this->body());
        $this->assertStringContainsString('<a href="tel:1400">1400</a> (chamada gratuita das 19h às 9h', $this->body(), 'The Linha 1400, with what a call costs.');
        $this->assertStringContainsString('0,10 € por minuto, de qualquer rede', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('Farmácia de serviço: ', $this->body(), 'No shift today: nothing in the bar «agora».');

        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@farmacias.example', 'password' => self::PASSWORD]]);
        $this->get(self::HOST, '/gestao/farmacias/turnos/novo');
        $this->post(self::HOST, '/gestao/farmacias/turnos/novo', ['pharmacy_shift__main' => ['pharmacy_id' => (string)$pharmacy->id, 'starts_on' => $today, 'ends_on' => $nextWeek, 'notes' => 'Serviço permanente']]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, '/farmacias');
        $this->assertStringContainsString('Farmácia do Largo', $this->body());
        $this->assertStringContainsString('Serviço permanente', $this->body());
        $this->assertStringContainsString('Escala da entidade fictícia', $this->body());
        $this->get(self::HOST, '/');
        // In the bar «agora» of every page: the name (the second to give way
        // when the line is short) and the phone; the cost of the call is on
        // /farmacias, not in the bar.
        $this->assertMatchesRegularExpression('#<li class="now-bar-item is-more shrinks-last">\s*<a class="now-bar-link" href="/farmacias">.*?<span class="sr-only">Farmácia de serviço: </span>.*?<span class="now-bar-text">Farmácia do Largo</span>\s*<span class="now-bar-wide-only">· 210 000 123</span>\s*<span class="now-bar-chevron#s', $this->body());
        $this->assertStringNotContainsString('now-bar-note', $this->body());
        $this->assertStringContainsString('<span class="now-bar-panel-label">Farmácia de serviço</span>', $this->body(), 'Behind «Mais» on the phone.');
        $this->get(self::HOST, '/farmacias');
        $this->assertStringContainsString('Farmácia de serviço: ', $this->body(), 'On every page.');

        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@farmacias.example', 'password' => self::PASSWORD]]);
        $this->get(self::HOST, '/gestao/farmacias/' . $pharmacy->id . '/apagar');
        $this->assertStringContainsString('todos os seus turnos', $this->body());
        $this->post(self::HOST, '/gestao/farmacias/' . $pharmacy->id . '/apagar', []);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Pharmacies.PharmacyShifts')->find()->count()));
    }

}
