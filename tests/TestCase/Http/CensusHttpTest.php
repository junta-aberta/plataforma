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
 * The censuses through real requests: the numbers written in the management
 * (with spaces between the thousands; a part of the population that does not
 * add up, or a number with decimals, is refused), the public page (the
 * population, the change, the tables with the shares, the households and the
 * source), the link of the home page only with numbers, a fregues refused in
 * the management and 404 without the feature.
 */
class CensusHttpTest extends HttpTestCase {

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
    private const HOST = 'censos.localhost';

/**
 * Name of the form.
 *
 * @var string
 */
    private const FORM = 'census__main';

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
        $this->_tenant = $this->createTenant('censos', ['domain' => self::HOST]);
        $this->setFeatures($this->_tenant, ['census' => true]);
        $this->_account('balcao@censos.example', Roles::STAFF);
        $this->_account('fregues@censos.example', Roles::FREGUES);
    }

/**
 * The numbers from the management to the site.
 *
 * @return void
 */
    public function testNumbersOnTheSite(): void {
        $this->get(self::HOST, '/censos');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('ainda não foram publicados', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('href="/censos"><', $this->body());
        $this->assertStringNotContainsString('A freguesia em números', $this->body());

        $this->_login('balcao@censos.example');
        $this->get(self::HOST, '/gestao/censos');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Censos 2011', $this->body());

        // The sexes do not add up; a number with decimals.
        $numbers = [
            'y2021_population' => '3 412', 'y2021_men' => '1628', 'y2021_women' => '1 700',
            'y2021_age_0_14' => '402', 'y2021_age_15_24' => '341', 'y2021_age_25_64' => '1.801', 'y2021_age_65' => '868',
            'y2021_households' => '1386', 'y2021_dwellings' => '1702,5',
            'y2011_population' => '3655',
        ];
        $this->post(self::HOST, '/gestao/censos', [self::FORM => $numbers]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Estes números somam 3 328 e a população residente é 3 412', $this->body());
        $this->assertStringContainsString('Escreva só o número, sem casas decimais', $this->body());
        $this->assertSame(0, $this->_count());

        $numbers['y2021_women'] = '1 784';
        $numbers['y2021_dwellings'] = '1 702';
        $this->post(self::HOST, '/gestao/censos', [self::FORM => $numbers]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(10, $this->_count());
        $this->get(self::HOST, '/gestao/censos');
        $this->assertStringContainsString('value="3412"', $this->body());

        $this->get(self::HOST, '/censos');
        $body = $this->body();
        $this->assertStringContainsString('3 412', $body);
        $this->assertStringContainsString('Menos 243 pessoas (6,6%) do que em 2011.', $body);
        $this->assertStringContainsString('52,3%', $body);
        $this->assertStringContainsString('65 ou mais anos', $body);
        $this->assertStringContainsString('25,4%', $body);
        $this->assertStringContainsString('2,5', $body);
        $this->assertStringContainsString('CC BY 4.0', $body);
        // The charts: the numbers as JSON for js/census.js, the tables kept.
        $this->assertMatchesRegularExpression('#<script type="application/json" id="census-data">\{"years":\[\{"year":2021,"values":\{[^<]*"population":3412#', $body);
        $this->assertMatchesRegularExpression('#<script type="module" src="/js/census\.js\?v=\d+">#', $body);
        $this->assertStringContainsString('data-census-chart="age"', $body);
        // 2011 without the parts: only 2021 in the tables.
        $this->assertStringNotContainsString('% em 2011', $body);
        // Only in the menu, never on the home page (config/surfaces.php).
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('A freguesia em números', $this->body());
        $this->assertStringContainsString('href="/censos"', $this->body());

        // Emptying a number removes it.
        $numbers['y2011_population'] = '';
        $this->post(self::HOST, '/gestao/censos', [self::FORM => $numbers]);
        $this->assertSame(9, $this->_count());
        $this->get(self::HOST, '/censos');
        $this->assertStringNotContainsString('do que em 2011', $this->body());
    }

/**
 * A fregues is refused in the management; without the feature, 404.
 *
 * @return void
 */
    public function testAccess(): void {
        $this->_login('fregues@censos.example');
        $this->get(self::HOST, '/gestao/censos');
        $this->assertSame(403, $this->statusCode());

        $this->setFeatures($this->_tenant, ['census' => false]);
        $this->get(self::HOST, '/censos');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Number of rows of the numbers.
 *
 * @return int
 */
    private function _count(): int {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Census.CensusFigures')->find()->count());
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
