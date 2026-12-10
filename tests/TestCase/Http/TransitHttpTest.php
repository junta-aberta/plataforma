<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Auth\Actor;
use App\Command\App as ConsoleCommand;
use App\Core\Auth\Roles;
use App\Core\Features\Features;
use App\Core\Imports\ImportJobs;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use TestCase\Fixture\GtfsFixture;
use TestCase\HttpTestCase;
use Transit\Service\TransitImport;

/**
 * The next buses through real requests, with a fictitious network read from
 * local files (nothing leaves the machine): the junta chooses the network
 * (imported at once) and a stop among two of the same name; the site shows
 * its next departures, with the source and the licence, and the home page
 * too; the source down keeps the last good departures with their date; an
 * expired schedule hides the block; a freguesia without a network shows
 * nothing and never the other's stops; 404 with the feature off.
 */
class TransitHttpTest extends HttpTestCase {

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Host of the freguesia with the network.
 *
 * @var string
 */
    private const HOST = 'autocarros.localhost';

/**
 * Host of the freguesia without a network.
 *
 * @var string
 */
    private const OTHER_HOST = 'sem-autocarros.localhost';

/**
 * Freguesia with the network.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Freguesia without a network.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_otherTenant;

/**
 * Folder of this test's feeds.
 *
 * @var string
 */
    private string $_folder;

/**
 * Two freguesias with the feature, an administrator of the junta in each,
 * and the network of the test (departures in 30 minutes, in 1 hour and
 * tomorrow).
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('autocarros', ['name' => 'Freguesia dos Autocarros', 'domain' => self::HOST]);
        $this->_otherTenant = $this->createTenant('sem-autocarros', ['name' => 'Freguesia Sem Autocarros', 'domain' => self::OTHER_HOST]);
        foreach ([$this->_tenant, $this->_otherTenant] as $tenant) {
            $this->setFeatures($tenant, ['transit' => true]);
            $this->_account($tenant, 'admin@autocarros.example');
        }
        $this->_folder = TMP . 'gtfs-http' . DS . bin2hex(random_bytes(6)) . DS;
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->_network('rede.zip', [$now->modify('+30 minutes'), $now->modify('+70 minutes'), $now->modify('+1 day +2 hours')], '-1 day', '+30 days');
    }

/**
 * Normal data: the network chosen and imported, a stop chosen (two have the
 * same name: the code tells them apart), its departures on the page and on
 * the home page, with the source; the daily job.
 *
 * @return void
 */
    public function testNextBuses(): void {
        $this->get(self::HOST, '/autocarros');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Os horários dos autocarros não estão disponíveis de momento.', $this->body(), 'No network yet.');

        $this->_login(self::HOST);
        $this->post(self::HOST, '/gestao/autocarros', ['transit_settings__main' => ['network' => 'teste']]);
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/gestao/autocarros?procurar=igreja');
        $this->assertStringContainsString('Rede guardada. Procure e escolha as paragens da freguesia.', $this->body());
        $this->assertStringContainsString('3 paragens na rede Rede de Teste.', $this->body(), 'Not the station, nor the stop no line serves.');
        $this->assertSame(2, substr_count($this->body(), '/escolher"'), 'Both stops named "Largo da Igreja".');
        $this->assertStringContainsString('openstreetmap.org/?mlat=41.400000', $this->body());

        $first = $this->_stop('S1');
        $this->post(self::HOST, '/gestao/autocarros/paragens/' . $first->id . '/escolher', []);
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/gestao/autocarros');
        $this->assertStringContainsString('Paragem «Largo da Igreja» escolhida.', $this->body());
        $this->assertStringContainsString('Paragens no site (1 de 10)', $this->body());

        $this->get(self::HOST, '/autocarros');
        $body = $this->body();
        $this->assertStringContainsString('Largo da Igreja', $body);
        $this->assertSame(2, substr_count($body, 'linha 10, para Centro'), 'The two departures of the next hours; not tomorrow\'s, nor S2\'s.');
        $this->assertStringContainsString($this->_localTime('+30 minutes'), $body);
        $this->assertStringContainsString('Fonte: <a href="https://autocarros.example/dados">Autocarros de Exemplo</a>, licença <a href="https://creativecommons.org/licenses/by/4.0/deed.pt">CC BY 4.0</a>', $body);
        $this->assertStringContainsString('em vigor até', $body);

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('Próximos autocarros', $this->body());
        $this->assertStringContainsString('href="/autocarros"', $this->body());

        $summary = $this->withTenant($this->_tenant, fn () => TransitImport::run());
        $this->assertSame('3 paragens, 3 partidas', $summary, 'The daily job: today\'s two and tomorrow\'s.');
    }

/**
 * The source down: the last good departures stay, with their date; the
 * management says why.
 *
 * @return void
 */
    public function testSourceUnavailable(): void {
        $this->_chooseFirstStop();
        $this->_configureNetwork(GtfsFixture::url($this->_folder . 'nao-existe.json'));

        $this->_login(self::HOST);
        $this->post(self::HOST, '/gestao/autocarros/atualizar', []);
        $this->get(self::HOST, '/gestao/autocarros');
        $this->assertStringContainsString('Os horários não foram atualizados: Erro: The catalogue of the network could not be read', $this->body());
        $this->assertStringContainsString('A última atualização falhou', $this->body());
        $this->assertStringContainsString('O site continua a mostrar os horários da atualização anterior.', $this->body());

        $this->get(self::HOST, '/autocarros');
        $this->assertSame(2, substr_count($this->body(), 'linha 10, para Centro'));
        $this->assertStringContainsString('Atualizados a ', $this->body());
    }

/**
 * An expired schedule (no departure ahead): the page says so, the home page
 * hides the block.
 *
 * @return void
 */
    public function testExpiredSchedule(): void {
        $this->_chooseFirstStop();
        $this->_network('caducada.zip', [new DateTimeImmutable('-3 days')], '-10 days', '-2 days');
        $this->withTenant($this->_tenant, fn () => TransitImport::run());

        $this->get(self::HOST, '/autocarros');
        $this->assertStringContainsString('Os horários dos autocarros não estão disponíveis de momento.', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('Próximos autocarros', $this->body());
    }

/**
 * A freguesia without a network: nothing on the site, never the other's
 * stops; with the feature off, 404.
 *
 * @return void
 */
    public function testFreguesiaWithoutData(): void {
        $this->_chooseFirstStop();

        $this->get(self::OTHER_HOST, '/autocarros');
        $this->assertStringContainsString('Os horários dos autocarros não estão disponíveis de momento.', $this->body());
        $this->assertStringNotContainsString('Largo da Igreja', $this->body());
        $this->get(self::OTHER_HOST, '/');
        $this->assertStringNotContainsString('Próximos autocarros', $this->body());
        $this->_login(self::OTHER_HOST);
        $this->get(self::OTHER_HOST, '/gestao/autocarros?procurar=igreja');
        $this->assertStringNotContainsString('Largo da Igreja', $this->body());
        $this->assertNull($this->withTenant($this->_otherTenant, fn () => TransitImport::run()), 'No network: nothing done.');
        $this->post(self::OTHER_HOST, '/gestao/autocarros/paragens/' . $this->_stop('S1')->id . '/escolher', []);
        $this->assertSame(404, $this->statusCode(), 'Another freguesia\'s stop.');

        $this->setFeatures($this->_otherTenant, ['transit' => false]);
        $this->get(self::OTHER_HOST, '/autocarros');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The stops of the configuration's default_stops (the seed of the
 * demonstration) are chosen when they first come in, and the import runs
 * after a seed (ImportJobs, afterSeed); the others are not.
 *
 * @return void
 */
    public function testDefaultStopsAfterSeed(): void {
        $results = $this->withTenant($this->_tenant, function (): array {
            Features::set('transit', true, ['network' => 'teste', 'default_stops' => ['S2']]);

            return ImportJobs::runForCurrentTenant(true);
        });
        $this->assertSame(['transit.gtfs'], array_keys($results), 'Only the jobs registered for after a seed.');
        $this->assertSame('3 paragens, 3 partidas', $results['transit.gtfs']['summary'], 'S2, 2 minutes after S1: today\'s two and tomorrow\'s.');
        $this->assertSame(1, (int)$this->_stop('S2')->selected);
        $this->assertSame(0, (int)$this->_stop('S1')->selected);
        $this->get(self::HOST, '/autocarros');
        $this->assertStringContainsString('Largo da Igreja', $this->body());
    }

/**
 * The network chosen and imported, and its first stop chosen, in the
 * freguesia with the network.
 *
 * @return void
 */
    private function _chooseFirstStop(): void {
        $this->withTenant($this->_tenant, function (): void {
            TransitImport::saveNetwork('teste');
            TransitImport::run();
            TableRegistry::get('Transit.TransitStops')->updateAll(['selected' => 1], ['stop_code' => 'S1']);
            TransitImport::run();
        });
    }

/**
 * Writes a feed of the network and points the network to it (here and in
 * the server).
 *
 * @param string $name File name.
 * @param array<int, \DateTimeImmutable> $departures Departures from S1.
 * @param string $from First day of the service (relative).
 * @param string $until Last day of the service (relative).
 * @return void
 */
    private function _network(string $name, array $departures, string $from, string $until): void {
        $timezone = new DateTimeZone('Europe/Lisbon');
        $zip = GtfsFixture::zip($this->_folder . $name, GtfsFixture::network($departures, (new DateTimeImmutable($from, $timezone))->format('Y-m-d'), (new DateTimeImmutable($until, $timezone))->format('Y-m-d')));
        $this->_configureNetwork(GtfsFixture::package($this->_folder . $name . '.json', $zip));
    }

/**
 * Points the network of the test to a catalogue (here and in the server).
 *
 * @param string $package Address of the catalogue.
 * @return void
 */
    private function _configureNetwork(string $package): void {
        $networks = ['teste' => [
            'label' => 'Rede de Teste',
            'package' => $package,
            'source' => 'Autocarros de Exemplo',
            'sourceUrl' => 'https://autocarros.example/dados',
            'licence' => 'CC BY 4.0',
            'licenceUrl' => 'https://creativecommons.org/licenses/by/4.0/deed.pt',
        ]];
        Configure::write('Transit.networks', $networks);
        $this->configureServer(['Transit.networks' => $networks]);
    }

/**
 * A stop of the freguesia with the network.
 *
 * @param string $code Code.
 * @return \Nata\ORM\Entity
 */
    private function _stop(string $code) {
        $stop = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Transit.TransitStops')->find()->andWhere(['TransitStops.stop_code' => $code])->first());
        $this->assertNotNull($stop, $code);

        return $stop;
    }

/**
 * A moment from now as the site writes it (14h05, Lisbon).
 *
 * @param string $offset Offset.
 * @return string
 */
    private function _localTime(string $offset): string {
        return (new DateTimeImmutable($offset))->setTimezone(new DateTimeZone('Europe/Lisbon'))->format('H\hi');
    }

/**
 * Logs in as the administrator of a freguesia.
 *
 * @param string $host Host.
 * @return void
 */
    private function _login(string $host): void {
        $this->_cookies = [];
        $this->get($host, '/entrar');
        $this->post($host, '/entrar', ['auth__login' => ['email' => 'admin@autocarros.example', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), 'Login on ' . $host);
    }

/**
 * Creates the administrator of the junta of a freguesia.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param string $email Email.
 * @return void
 */
    private function _account(Tenant $tenant, string $email): void {
        $this->withTenant($tenant, function () use ($email): void {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Administração',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::JUNTA_ADMIN, Actor::console(new ConsoleCommand()));
        });
    }

}
