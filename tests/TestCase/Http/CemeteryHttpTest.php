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
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The cemetery through real requests: a cemetery, a plot, a concession and a
 * burial made in the management area; the concessions ending soon on the
 * overview; the public search of where a person is buried, only in the
 * cemeteries that allow it and never showing the holders.
 */
class CemeteryHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'cemiterio.localhost';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the cemetery feature and a logged-in staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('cemiterio');
        $this->setFeatures($this->_tenant, ['cemetery' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@cemiterio.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash('uma frase longa de teste', PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@cemiterio.example', 'password' => 'uma frase longa de teste']]);
    }

/**
 * Cemetery, plot, concession, burial, overview, public search, exhumation.
 *
 * @return void
 */
    public function testCemetery(): void {
        $this->get(self::HOST, '/gestao/cemiterio');
        $this->assertStringContainsString('registar o cemitério', $this->body());

        $this->get(self::HOST, '/gestao/cemiterio/cemiterios/novo');
        $this->post(self::HOST, '/gestao/cemiterio/cemiterios/novo', ['cemetery__main' => [
            'name' => 'Cemitério de Teste',
            'address' => 'Rua do Cemitério',
            'description' => '',
            'search_enabled' => '1',
            'published' => '1',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $cemetery = $this->_row('Cemeteries');

        $this->get(self::HOST, '/gestao/cemiterio/sepulturas/nova');
        $this->post(self::HOST, '/gestao/cemiterio/sepulturas/nova', ['plot__main' => $this->_plot((int)$cemetery->id)]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $plot = $this->_row('CemeteryPlots');
        $this->assertStringEndsWith('/gestao/cemiterio/sepulturas/' . $plot->id, (string)$this->location());
        $this->post(self::HOST, '/gestao/cemiterio/sepulturas/nova', ['plot__main' => $this->_plot((int)$cemetery->id)]);
        $this->assertStringContainsString('Já existe uma sepultura com este talhão', $this->body());

        // A temporary concession needs its end; it shows on the overview while it ends soon.
        $concessionUrl = '/gestao/cemiterio/sepulturas/' . $plot->id . '/concessoes/nova';
        $this->get(self::HOST, $concessionUrl);
        $this->post(self::HOST, $concessionUrl, ['concession__main' => $this->_concession(['ends_on' => ''])]);
        $this->assertStringContainsString('Uma concessão temporária tem data de fim.', $this->body());
        $this->post(self::HOST, $concessionUrl, ['concession__main' => $this->_concession()]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/gestao/cemiterio');
        $this->assertStringContainsString('Concessões temporárias a terminar', $this->body());
        $this->assertStringContainsString('Rosa Titular', $this->body());

        // A burial makes the free plot occupied.
        $burialUrl = '/gestao/cemiterio/sepulturas/' . $plot->id . '/inumacoes/nova';
        $this->get(self::HOST, $burialUrl);
        // A new burial starts as still buried (the empty option, value '', is selected).
        $this->assertMatchesRegularExpression('#<select[^>]*removal_kind[^>]*>\s*<option value="" selected>Continua sepultada</option>#', $this->body());
        $this->post(self::HOST, $burialUrl, ['burial__main' => $this->_burial(['buried_on' => '2010-01-01'])]);
        $this->assertStringContainsString('A inumação tem de ser depois do óbito.', $this->body());
        $this->post(self::HOST, $burialUrl, ['burial__main' => $this->_burial()]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('occupied', $this->_row('CemeteryPlots')->status);
        $this->get(self::HOST, '/gestao/cemiterio/sepulturas/' . $plot->id);
        $this->assertStringContainsString('Joaquim Exemplo', $this->body());
        $this->assertStringContainsString('Em vigor', $this->body());

        // The plot keeps its history: not deleted.
        $this->post(self::HOST, '/gestao/cemiterio/sepulturas/' . $plot->id . '/apagar');
        $this->assertNotNull($this->_row('CemeteryPlots'));

        // Public search: the buried person and the plot, never the holder.
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, '/cemiterio?nome=' . rawurlencode('joaquim exemplo'));
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Joaquim Exemplo', $this->body());
        $this->assertStringContainsString('1931–2019', $this->body());
        $this->assertStringContainsString('Sepultura, Talhão B, n.º 12', $this->body());
        $this->assertStringNotContainsString('Rosa Titular', $this->body());
        $this->get(self::HOST, '/cemiterio?nome=' . rawurlencode('%'));
        $this->assertStringNotContainsString('Joaquim Exemplo', $this->body());

        // After the exhumation, the person is no longer found.
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@cemiterio.example', 'password' => 'uma frase longa de teste']]);
        $burial = $this->_row('CemeteryBurials');
        $this->get(self::HOST, '/gestao/cemiterio/inumacoes/' . $burial->id . '/editar');
        $this->post(self::HOST, '/gestao/cemiterio/inumacoes/' . $burial->id . '/editar', ['burial__main' => $this->_burial(['removal_kind' => 'exhumation', 'removed_on' => ''])]);
        $this->assertStringContainsString('Indique a data da exumação ou da trasladação.', $this->body());
        $this->post(self::HOST, '/gestao/cemiterio/inumacoes/' . $burial->id . '/editar', ['burial__main' => $this->_burial(['removal_kind' => 'exhumation', 'removed_on' => '2024-05-02', 'destination' => 'Ossário n.º 4'])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/cemiterio?nome=Joaquim');
        $this->assertStringContainsString('Não encontrámos ninguém', $this->body());

        // Without the search, the page has no search form.
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Cemetery.Cemeteries')->updateAll(['search_enabled' => 0], ['id' => (int)$cemetery->id]));
        $this->get(self::HOST, '/cemiterio');
        $this->assertStringContainsString('Cemitério de Teste', $this->body());
        $this->assertStringNotContainsString('Onde está sepultado', $this->body());
        $this->assertStringNotContainsString('"@type":"Cemetery"', $this->body(), 'No structured data without opening hours.');

        // The hours of the cemetery: its own page, its own special days, gone with it.
        $hoursUrl = '/gestao/cemiterio/cemiterios/' . $cemetery->id . '/horario';
        $this->get(self::HOST, $hoursUrl);
        $this->assertSame(200, $this->statusCode());
        $week = array_fill(1, 7, [['opens' => '08:00', 'closes' => '18:00'], ['opens' => '', 'closes' => '']]);
        $this->post(self::HOST, $hoursUrl, ['hours' => $week, 'note' => 'De novembro a fevereiro, fecha às 17h00.']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->post(self::HOST, $hoursUrl . '/dias-especiais', ['date' => '2099-11-02', 'label' => 'Dia dos Fiéis Defuntos', 'opens_0' => '07:00', 'closes_0' => '20:00']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/cemiterio');
        $this->assertStringContainsString('<dt>Todos os dias</dt>', $this->body());
        $this->assertStringContainsString('De novembro a fevereiro, fecha às 17h00.', $this->body());
        $this->assertStringContainsString('"@type":"Cemetery","name":"Cemitério de Teste"', $this->body());
        $this->assertStringContainsString('"openingHoursSpecification":[{"@type":"OpeningHoursSpecification","dayOfWeek":["https://schema.org/Monday",', $this->body());
        $this->get(self::HOST, $hoursUrl);
        $this->assertStringContainsString('Dia dos Fiéis Defuntos', $this->body());
        $this->assertSame(['cemetery-' . $cemetery->id], $this->withTenant($this->_tenant, fn () => array_map(fn ($day): string => (string)$day->schedule_key, TableRegistry::get('Hours.SpecialDays')->find()->toArray())));

        $this->setFeatures($this->_tenant, ['cemetery' => false]);
        $this->get(self::HOST, '/cemiterio');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Fields of a plot.
 *
 * @param int $cemeteryId Cemetery.
 * @return array<string, string>
 */
    private function _plot(int $cemeteryId): array {
        return ['cemetery_id' => (string)$cemeteryId, 'section' => 'Talhão B', 'number' => '12', 'type' => 'grave', 'status' => 'free', 'notes' => ''];
    }

/**
 * Fields of a temporary concession ending in a month.
 *
 * @param array<string, string> $overrides Values to change.
 * @return array<string, string>
 */
    private function _concession(array $overrides = []): array {
        return $overrides + [
            'kind' => 'temporary',
            'holder_name' => 'Rosa Titular',
            'holder_tax_number' => '',
            'holder_address' => '',
            'holder_phone' => '',
            'holder_email' => '',
            'starts_on' => '2021-01-10',
            'ends_on' => gmdate('Y-m-d', time() + 30 * 86400),
            'reference' => 'Alvará n.º 3/2021',
            'notes' => '',
        ];
    }

/**
 * Fields of a burial.
 *
 * @param array<string, string> $overrides Values to change.
 * @return array<string, string>
 */
    private function _burial(array $overrides = []): array {
        return $overrides + [
            'deceased_name' => 'Joaquim Exemplo',
            'born_on' => '1931-04-02',
            'died_on' => '2019-03-01',
            'buried_on' => '2019-03-03',
            'funeral_home' => '',
            'removal_kind' => '',
            'removed_on' => '',
            'destination' => '',
            'notes' => '',
        ];
    }

/**
 * The (only) row of a table of the module in the test tenant.
 *
 * @param string $table Table alias.
 * @return \Nata\ORM\Entity
 */
    private function _row(string $table): Entity {
        $row = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Cemetery.' . $table)->find()->first());
        $this->assertNotNull($row);

        return $row;
    }

}
