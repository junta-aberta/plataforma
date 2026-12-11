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
 * The next buses and trains through real requests, with fictitious networks
 * read from local files (nothing leaves the machine): the junta chooses the
 * networks (imported at once) and a stop among two of the same name; the
 * site shows the departures left today, with the source and the licence, and
 * the home page too; a railway beside the buses (the train's kind and
 * number, the accents of the station names); the source down keeps the last
 * good departures with their date; an expired schedule hides the block; a
 * freguesia without a network shows nothing and never the other's stops;
 * 404 with the feature off.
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
 * The departures of the test networks from now (30 minutes, 70 minutes and
 * tomorrow).
 *
 * @var array<int, \DateTimeImmutable>
 */
    private array $_departures;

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
        $this->_departures = [$now->modify('+30 minutes'), $now->modify('+70 minutes'), $now->modify('+1 day +2 hours')];
        $this->_network('rede.zip', $this->_departures, '-1 day', '+30 days');
    }

/**
 * Normal data: the network chosen and imported, a stop chosen (two have the
 * same name: the code tells them apart), the departures left today on the
 * page (the nearest as «dentro de N min») and on the home page, with the
 * source; the daily job.
 *
 * @return void
 */
    public function testNextBuses(): void {
        $this->get(self::HOST, '/autocarros');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Os horários não estão disponíveis de momento.', $this->body(), 'No network yet.');

        $this->_login(self::HOST);
        $this->post(self::HOST, '/gestao/autocarros', ['transit_settings__main' => ['networks' => ['teste']]]);
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/gestao/autocarros?procurar=igreja');
        $this->assertStringContainsString('Redes guardadas. Procure e escolha as paragens da freguesia.', $this->body());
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
        $this->assertStringContainsString('<h1 class="text-2xl-bold text-neutral-900">Próximos autocarros</h1>', $body);
        $this->assertStringContainsString('Largo da Igreja', $body);
        $today = $this->_todayCount();
        $this->assertSame($today, substr_count($body, 'data-departure='), 'The departures left today; not tomorrow\'s, nor S2\'s.');
        if ($today === 0) {
            $this->assertStringContainsString('Hoje já não há partidas. A próxima é amanhã', $body, 'Near midnight.');
        } else {
            $this->assertStringContainsString('Linha</th><th scope="col">Destino</th><th scope="col">Parte', $body);
            $this->assertMatchesRegularExpression('/dentro de (29|30) min/', $body, 'The nearest, as minutes.');
            $this->assertStringContainsString('<td class="font-semibold">10</td>', $body);
            $this->assertStringContainsString('<td>Centro</td>', $body);
        }
        if ($today === 2) {
            $this->assertStringContainsString('data-time="' . $this->_localTime('+70 minutes') . '"', $body);
            $this->assertStringContainsString('>' . $this->_localTime('+70 minutes') . '</time>', $body, 'Past half an hour, the time.');
        }
        $this->assertStringContainsString('Fonte: <a href="https://autocarros.example/dados">Autocarros de Exemplo</a>, licença <a href="https://creativecommons.org/licenses/by/4.0/deed.pt">CC BY 4.0</a>', $body);
        $this->assertStringContainsString('em vigor até', $body);

        if ($today > 0) {
            $this->get(self::HOST, '/');
            // In the bar «agora» of every page: the next departure, in minutes.
            $this->assertStringContainsString('<span class="sr-only">Próximo autocarro na paragem Largo da Igreja: </span>', $this->body());
            $this->assertMatchesRegularExpression('#<a class="now-bar-link" href="/autocarros">.*?<strong>10</strong>\s*<span class="now-bar-text">Centro</span>\s*<span class="now-bar-wide-only">· (29|30) min</span>#s', $this->body());
        }

        $summary = $this->withTenant($this->_tenant, fn () => TransitImport::run());
        $this->assertSame('3 paragens, 3 partidas', $summary, 'The daily job: today\'s two and tomorrow\'s.');
    }

/**
 * The main stop: without one, the bar «agora» shows the next departure of all
 * the chosen stops; marked, the main stop's (S2 leaves 2 minutes after S1);
 * only one at a time, and a stop taken out of the site stops being the main.
 *
 * @return void
 */
    public function testMainStop(): void {
        $this->_chooseFirstStop();
        $this->withTenant($this->_tenant, function (): void {
            TableRegistry::get('Transit.TransitStops')->updateAll(['selected' => 1], ['stop_code' => 'S2']);
            TransitImport::run();
        });
        if ($this->_todayCount() === 0) {
            $this->markTestSkipped('Near midnight: nothing leaves today.');
        }
        $stops = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Transit.TransitStops')->find()->andWhere(['TransitStops.stop_code IN' => ['S1', 'S2']])->toArray());
        $ids = [];
        foreach ($stops as $stop) {
            $ids[(string)$stop->stop_code] = (int)$stop->id;
        }
        // S2 leaves at 31 or 32 minutes: still in minutes, not the time.
        $this->configureServer(['Transit.relativeMinutes' => 60]);
        $bar = '#<a class="now-bar-link" href="/autocarros">.*?<span class="now-bar-wide-only">· (\d+) min</span>#s';

        $this->get(self::HOST, '/');
        $this->assertMatchesRegularExpression($bar, $this->body());
        preg_match($bar, $this->body(), $match);
        $this->assertContains((int)$match[1], [29, 30], 'Without a main stop: the soonest, at S1.');

        $this->_login(self::HOST);
        $this->get(self::HOST, '/gestao/autocarros');
        $this->assertSame(2, substr_count($this->body(), 'Tornar principal'));
        $this->post(self::HOST, '/gestao/autocarros/paragens/' . $ids['S2'] . '/principal');
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/gestao/autocarros');
        $this->assertStringContainsString('<span class="status-badge">Principal</span>', $this->body());
        $this->assertSame(1, substr_count($this->body(), 'Tornar principal'));

        $this->get(self::HOST, '/');
        preg_match($bar, $this->body(), $match);
        $this->assertContains((int)$match[1], [31, 32], 'The main stop, S2.');

        // Only one at a time.
        $this->post(self::HOST, '/gestao/autocarros/paragens/' . $ids['S1'] . '/principal');
        $this->assertSame(['S1'], $this->withTenant($this->_tenant, fn () => array_map(fn ($stop) => (string)$stop->stop_code, TableRegistry::get('Transit.TransitStops')->find()->andWhere(['TransitStops.main' => 1])->toArray())));

        // Taken out of the site, it is no longer the main stop.
        $this->post(self::HOST, '/gestao/autocarros/paragens/' . $ids['S1'] . '/retirar');
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Transit.TransitStops')->find()->andWhere(['TransitStops.main' => 1])->count()));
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
        $this->assertStringContainsString('Nem todos os horários foram atualizados: Erro: The catalogue of the network could not be read', $this->body());
        $this->assertStringContainsString('A última atualização falhou', $this->body());
        $this->assertStringContainsString('O site continua a mostrar os horários da atualização anterior.', $this->body());

        $this->get(self::HOST, '/autocarros');
        $this->assertStringContainsString('Largo da Igreja', $this->body());
        $this->assertSame($this->_todayCount(), substr_count($this->body(), 'data-departure='));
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
        $this->assertStringContainsString('Os horários não estão disponíveis de momento.', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('Próximos autocarros', $this->body());
    }

/**
 * Buses and trains together: the railway beside the bus network, its
 * station chosen; the trains in their table (the time, the kind and number
 * of the train, the destination with its accents), the title and the menu
 * say both, each network has its source; taking the railway out takes its
 * stations with it.
 *
 * @return void
 */
    public function testBusesAndTrains(): void {
        $timezone = new DateTimeZone('Europe/Lisbon');
        $railway = GtfsFixture::zip($this->_folder . 'comboios.zip', GtfsFixture::railway($this->_departures, (new DateTimeImmutable('-1 day', $timezone))->format('Y-m-d'), (new DateTimeImmutable('+30 days', $timezone))->format('Y-m-d')));
        $this->_configureNetwork(GtfsFixture::package($this->_folder . 'rede.zip.json', $this->_folder . 'rede.zip'), ['comboios' => [
            'label' => 'Comboios de Teste',
            'mode' => 'rail',
            'zip' => GtfsFixture::url($railway),
            'source' => 'Comboios de Exemplo',
            'sourceUrl' => 'https://comboios.example/dados',
            'licence' => 'sem licença declarada',
            'licenceUrl' => 'https://comboios.example/dados',
            'accents' => true,
            'routeNames' => ['R' => 'Regional', 'Linha *' => 'Urbano'],
        ]]);
        $this->_login(self::HOST);
        $this->post(self::HOST, '/gestao/autocarros', ['transit_settings__main' => ['networks' => ['teste', 'comboios']]]);
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/gestao/autocarros?procurar=guimar');
        $this->assertStringContainsString('2 paragens na rede Comboios de Teste.', $this->body(), 'Both stations, only the served ones.');
        $this->assertStringContainsString('Estação de comboios', $this->body());
        $this->assertStringContainsString('Guimarães', $this->body(), 'The accents the feed left out.');
        $station = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Transit.TransitStops')->find()->andWhere(['TransitStops.network' => 'comboios', 'TransitStops.stop_code' => 'C1'])->first());
        $this->assertSame('rail', (string)$station->mode);
        $this->post(self::HOST, '/gestao/autocarros/paragens/' . $this->_stop('S1')->id . '/escolher', []);
        $this->post(self::HOST, '/gestao/autocarros/paragens/' . $station->id . '/escolher', []);

        $this->get(self::HOST, '/autocarros');
        $body = $this->body();
        $this->assertStringContainsString('<h1 class="text-2xl-bold text-neutral-900">Próximos autocarros e comboios</h1>', $body);
        $this->assertStringContainsString('<title>Próximos autocarros e comboios', $body);
        $this->assertStringContainsString('Estação · Comboios de Teste', $body);
        $today = $this->_todayCount();
        if ($today > 0) {
            $this->assertStringContainsString('Hora</th><th scope="col">Comboio</th><th scope="col">Destino', $body);
            $this->assertStringContainsString('<td>Regional 860</td>', $body);
            $this->assertStringContainsString('<td>Porto Campanhã</td>', $body);
        } else {
            $this->assertStringContainsString('Regional 860, para Porto Campanhã.', $body, 'Near midnight: the next one, tomorrow.');
        }
        $this->assertSame(2 * $today, substr_count($body, 'data-departure='), 'The bus stop and the station.');
        $this->assertLessThan(strpos($body, 'Guimarães'), strpos($body, 'Largo da Igreja'), 'The bus stops first.');
        $this->assertStringContainsString('Horários da rede Rede de Teste', $body);
        $this->assertStringContainsString('Horários da rede Comboios de Teste', $body);
        $this->assertStringContainsString('licença <a href="https://comboios.example/dados">sem licença declarada</a>', $body);

        $this->post(self::HOST, '/gestao/autocarros', ['transit_settings__main' => ['networks' => ['teste']]]);
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Transit.TransitStops')->find()->andWhere(['TransitStops.network' => 'comboios'])->count()), 'The railway\'s stations go with it.');
        $this->get(self::HOST, '/autocarros');
        $this->assertStringContainsString('<h1 class="text-2xl-bold text-neutral-900">Próximos autocarros</h1>', $this->body());
        $this->assertStringNotContainsString('Guimarães', $this->body());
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
        $this->assertStringContainsString('Os horários não estão disponíveis de momento.', $this->body());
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
 * after a seed (ImportJobs, afterSeed); the others are not. The older form
 * of the configuration (one network, a list of stops) is still read, and
 * the import writes the current one.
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
        $config = $this->withTenant($this->_tenant, fn (): array => Features::config('transit'));
        $this->assertSame(['teste'], $config['networks']);
        $this->assertSame(['teste' => ['S2']], $config['default_stops']);
        $this->assertArrayNotHasKey('network', $config);
        $this->assertNotNull($config['state']['teste']['batch']);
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
            TransitImport::saveNetworks(['teste']);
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
 * @param array<string, array> $others Other networks offered.
 * @return void
 */
    private function _configureNetwork(string $package, array $others = []): void {
        $networks = ['teste' => [
            'label' => 'Rede de Teste',
            'package' => $package,
            'source' => 'Autocarros de Exemplo',
            'sourceUrl' => 'https://autocarros.example/dados',
            'licence' => 'CC BY 4.0',
            'licenceUrl' => 'https://creativecommons.org/licenses/by/4.0/deed.pt',
        ]] + $others;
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
 * How many of the departures of the test (30 and 70 minutes from now) are
 * still today in Lisbon: near midnight, fewer.
 *
 * @return int
 */
    private function _todayCount(): int {
        $timezone = new DateTimeZone('Europe/Lisbon');
        $today = (new DateTimeImmutable('now', $timezone))->format('Y-m-d');

        return count(array_filter(array_slice($this->_departures, 0, 2), fn (DateTimeImmutable $moment): bool => $moment->setTimezone($timezone)->format('Y-m-d') === $today));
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
