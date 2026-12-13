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
 * Pharmacies on duty through real requests, at fixed moments
 * (Pharmacies.now): without a shift the page points to the published
 * schedule; a shift by the hour (an end before the start refused), entered by
 * hand or imported from a CSV file; on Sunday at 15h00 and on Monday at 3h00
 * the page and the bar «agora» show Sunday's pharmacy; a pharmacy of another
 * freguesia gets the box about the concelho's schedule; the dashboard warns
 * when the schedule ends; the pharmacy is deleted with its shifts.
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
        $this->_tenant = $this->createTenant('farmacias', ['name' => 'Freguesia de Vale Teste']);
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
 * Settings, pharmacy, shift by the hour, page at Sunday 15h00 and Monday
 * 3h00, the bar «agora», deletion.
 *
 * @return void
 */
    public function testDutyPharmacy(): void {
        $this->configureServer(['Pharmacies.now' => '2026-12-13 15:00']);
        $this->_login();
        $this->get(self::HOST, '/gestao/farmacias/configuracao');
        $this->post(self::HOST, '/gestao/farmacias/configuracao', ['pharmacy_settings__main' => ['source_name' => 'Escala da entidade fictícia', 'source_url' => 'https://escala.example/turnos', 'junta_latitude' => '41,44', 'junta_longitude' => '-8,30', 'night_advice' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        // A shift needs a pharmacy first.
        $this->get(self::HOST, '/gestao/farmacias/turnos/novo');
        $this->assertSame(303, $this->statusCode());

        $this->get(self::HOST, '/gestao/farmacias/nova');
        $this->post(self::HOST, '/gestao/farmacias/nova', ['pharmacy__main' => ['name' => 'Farmácia do Largo de Vale Teste', 'short_name' => 'Farmácia do Largo', 'address' => 'Largo da Igreja, 3', 'freguesia' => '', 'latitude' => '41.442, -8.301', 'longitude' => '', 'phone' => '210 000 123', 'night_note' => 'À noite, ao postigo']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $pharmacy = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Pharmacies.Pharmacies')->find()->first());
        $this->assertSame('41.442000', (string)$pharmacy->latitude, 'The pasted pair goes to both fields.');
        $this->assertSame('-8.301000', (string)$pharmacy->longitude);

        $this->get(self::HOST, '/gestao/farmacias/turnos/novo');
        $this->post(self::HOST, '/gestao/farmacias/turnos/novo', ['pharmacy_shift__main' => ['pharmacy_id' => (string)$pharmacy->id, 'starts_at' => '2026-12-20T09:00', 'ends_at' => '2026-12-13T09:00', 'notes' => '']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('O fim do turno tem de ser depois do início.', $this->body());

        $this->_logout();
        $this->get(self::HOST, '/farmacias');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('ainda não tem a farmácia de serviço agora', $this->body());
        $this->assertStringContainsString('https://escala.example/turnos', $this->body());
        $this->assertStringContainsString('<a href="tel:1400">ligar 1400</a>', $this->body(), 'The Linha 1400, with what a call costs.');
        $this->assertStringContainsString('0,10 € por minuto, de qualquer rede', $this->body());
        $this->assertStringContainsString('Antes de ir à noite, ligue para confirmar.', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('Farmácia de serviço: ', $this->body(), 'No shift now: nothing in the bar «agora».');

        $this->_login();
        $this->get(self::HOST, '/gestao/farmacias/turnos/novo');
        $this->post(self::HOST, '/gestao/farmacias/turnos/novo', ['pharmacy_shift__main' => ['pharmacy_id' => (string)$pharmacy->id, 'starts_at' => '2026-12-13T09:00', 'ends_at' => '2026-12-20T09:00', 'notes' => 'Aberta 24 horas']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->_logout();

        foreach (['2026-12-13 15:00' => 'até domingo, 20 de dezembro, às 9h00', '2026-12-14 03:00' => 'até domingo às 9h00'] as $now => $until) {
            $this->configureServer(['Pharmacies.now' => $now]);
            $this->get(self::HOST, '/farmacias');
            $body = $this->body();
            $this->assertStringContainsString('<h2 id="pharmacy-on-duty" class="pharmacy-duty-name">Farmácia do Largo de Vale Teste</h2>', $body, $now);
            $this->assertStringContainsString('<strong>De serviço agora</strong> · ' . $until, $body, $now);
            $this->assertStringContainsString('Na freguesia, a 240 m da junta', $body);
            $this->assertStringContainsString('Aberta 24 horas. À noite, ao postigo.', $body);
            $this->assertStringContainsString('<a href="tel:210000123" class="button">', $body, 'Call, the main button.');
            $this->assertStringContainsString('https://www.google.com/maps/dir/?api=1&amp;destination=41.442000,-8.301000', $body, 'How to get there.');
            $this->assertStringNotContainsString('pharmacy-outside', $body, 'In the freguesia: no box.');
            $this->assertStringContainsString('<tr class="is-current">', $body);
            $this->assertStringContainsString('<h2 id="pharmacy-list" class="text-xl-bold">Farmácias de Vale Teste</h2>', $body);
            $this->assertStringContainsString('Escala da entidade fictícia', $body);
            // The bar «agora» on every page: the short name and the phone; on
            // /farmacias it is the current page.
            $this->assertMatchesRegularExpression('#<a class="now-bar-link is-current" href="/farmacias" aria-current="page">.*?<span class="sr-only">Farmácia de serviço: </span>.*?<span class="now-bar-text">Farmácia do Largo</span>\s*<span class="now-bar-wide-only">· 210 000 123</span>#s', $body, $now);
            $this->get(self::HOST, '/');
            $this->assertMatchesRegularExpression('#<a class="now-bar-link" href="/farmacias">.*?<span class="now-bar-text">Farmácia do Largo</span>#s', $this->body(), $now);
        }

        $this->_login();
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('está a terminar: importar a escala seguinte', $this->body(), 'The schedule ends within 14 days.');
        $this->get(self::HOST, '/gestao/farmacias/' . $pharmacy->id . '/apagar');
        $this->assertStringContainsString('todos os seus turnos', $this->body());
        $this->post(self::HOST, '/gestao/farmacias/' . $pharmacy->id . '/apagar', []);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Pharmacies.PharmacyShifts')->find()->count()));
    }

/**
 * The schedule imported from a CSV file (a wrong line: nothing imported),
 * with the pharmacy on duty in another freguesia: the box about the
 * concelho's schedule, and the list of the freguesia without it.
 *
 * @return void
 */
    public function testImportAndPharmacyOfAnotherFreguesia(): void {
        $this->configureServer(['Pharmacies.now' => '2026-12-14 03:00']);
        $this->withTenant($this->_tenant, function () {
            TableRegistry::get('Pharmacies.Pharmacies')->save(['name' => 'Farmácia Central de Vale Teste', 'short_name' => 'Farmácia Central', 'phone' => '200 000 210']);
            TableRegistry::get('Pharmacies.Pharmacies')->save(['name' => 'Farmácia Nova do Outeiro', 'freguesia' => 'Outeiro Teste', 'phone' => '200 000 250']);
        });
        $this->_login();
        $this->get(self::HOST, '/gestao/farmacias/importar');
        $this->assertSame(200, $this->statusCode());
        $this->postMultipart(self::HOST, '/gestao/farmacias/importar', ['pharmacy_import__main' => ['file' => '']], ['file' => [['name' => 'escala.csv', 'type' => 'text/csv', 'content' => "Farmácia;Início;Fim\nFarmácia da Lua;13/12/2026 09:00;20/12/2026 09:00\n"]]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Linha 2: a farmácia «Farmácia da Lua» não está na lista das farmácias.', $this->body());

        $csv = "Farmácia;Início;Fim;Nota\nFarmácia Nova do Outeiro;13/12/2026 09:00;20/12/2026 09:00;Aberta 24 horas\nFarmácia Central;20/12/2026 09:00;27/12/2026 09:00;\n";
        $this->postMultipart(self::HOST, '/gestao/farmacias/importar', ['pharmacy_import__main' => ['file' => '']], ['file' => [['name' => 'escala.csv', 'type' => 'text/csv', 'content' => $csv]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/gestao/farmacias');
        $this->assertStringContainsString('Escala importada: 2 turnos.', $this->body());
        $this->_logout();

        $this->get(self::HOST, '/farmacias');
        $body = $this->body();
        $this->assertStringContainsString('Agora nenhuma farmácia de Vale Teste está de serviço. A escala é do concelho: a farmácia de serviço mais perto fica em Outeiro Teste.', $body);
        $this->assertStringContainsString('Farmácia Nova do Outeiro</h2>', $body);
        $this->assertStringContainsString('Inclui o feriado de 25 dez. (Natal)', $body, 'The next week has Christmas.');
        $this->assertSame(1, substr_count($body, '<li class="content-card is-framed">'), 'The list of the freguesia has only its own.');
    }

/**
 * Logs in the staff account.
 *
 * @return void
 */
    private function _login(): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@farmacias.example', 'password' => self::PASSWORD]]);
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
