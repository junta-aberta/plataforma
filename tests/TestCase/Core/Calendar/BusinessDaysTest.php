<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Calendar;

use App\Core\Cache\TenantCache;
use App\Core\Calendar\BusinessDays;
use App\Core\Calendar\CalendasClient;
use App\Core\Calendar\HolidayCalendar;
use App\Core\Calendar\Holidays;
use Nata\Core\Configure;
use TestCase\DatabaseTestCase;

/**
 * Business days of a tenant: the holidays from Calendas when it is configured
 * (and cached, also its failures), otherwise the national holidays computed
 * here and the tenant's municipal holiday.
 */
class BusinessDaysTest extends DatabaseTestCase {

/**
 * Calendas settings before the test.
 *
 * @var array
 */
    private array $_calendas = [];

/**
 * Keeps the Calendas settings.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_calendas = (array)Configure::read('Calendas');
    }

/**
 * Puts the Calendas settings back.
 *
 * @return void
 */
    protected function tearDown(): void {
        Configure::write('Calendas', $this->_calendas);
        parent::tearDown();
    }

/**
 * Easter and the national holidays that move with it; the municipal rules.
 *
 * @return void
 */
    public function testLocalHolidays(): void {
        $this->assertSame('2024-03-31', Holidays::easter(2024));
        $this->assertSame('2025-04-20', Holidays::easter(2025));
        $this->assertSame('2026-04-05', Holidays::easter(2026));
        $this->assertSame('2027-03-28', Holidays::easter(2027));

        $national = Holidays::national(2026);
        $this->assertCount(13, $national);
        $this->assertContains('2026-04-03', $national);
        $this->assertContains('2026-06-04', $national);
        $this->assertContains('2026-12-08', $national);

        $this->assertSame('2026-05-14', Holidays::municipal(Holidays::ASCENSION, 2026));
        $this->assertSame('2026-04-06', Holidays::municipal(Holidays::EASTER_MONDAY, 2026));
        $this->assertSame('2026-06-24', Holidays::municipal('06-24', 2026));
        $this->assertNull(Holidays::municipal('02-30', 2026));
        $this->assertNull(Holidays::municipal(null, 2026));
        $this->assertFalse(Holidays::isValidRule('13-01'));
    }

/**
 * Without Calendas: weekends, the national holidays and the municipal one
 * are skipped; the start does not count.
 *
 * @return void
 */
    public function testAddWithoutCalendas(): void {
        Configure::write('Calendas.apiKey', '');
        $tenant = $this->createTenant('dias-uteis', ['municipal_holiday' => '06-24', 'concelho_code' => '0308']);
        $this->withTenant($tenant, function () {
            $days = new BusinessDays();
            $this->assertSame('2026-06-25', $days->add('2026-06-22', 2));
            $this->assertSame('2026-12-09', $days->add('2026-12-04', 2));
            $this->assertSame('2026-12-07', $days->add('2026-12-05', 0));
            $this->assertSame('2026-12-04', $days->add('2026-12-04', 0));
            $this->assertFalse($days->isBusinessDay('2026-06-24'));
        });
    }

/**
 * With Calendas: its holidays (only the days off) replace the local ones and
 * are cached; a failure falls back to the local ones and is not asked again
 * before Calendas.retryAfter.
 *
 * @return void
 */
    public function testCalendasAndItsFailures(): void {
        Configure::write('Calendas.apiKey', 'cal_teste');
        $tenant = $this->createTenant('calendas', ['municipal_holiday' => '06-24', 'concelho_code' => '0308']);
        $this->withTenant($tenant, function () {
            TenantCache::delete('holidays.0308.2026', 'holidays');
            TenantCache::delete('holidays.0308.2027', 'holidays');
            $body = json_encode(['data' => ['year' => 2026, 'holidays' => [
                ['date' => '2026-01-01', 'scope' => 'national'],
                ['date' => '2026-02-17', 'scope' => 'optional'],
                ['date' => '2026-07-01', 'scope' => 'municipal'],
                ['date' => '2025-12-25', 'scope' => 'national'],
            ]], 'warnings' => []]);
            $client = new FakeCalendasClient($body);
            $calendar = new HolidayCalendar($client);
            $this->assertSame(['2026-01-01', '2026-07-01'], $calendar->holidays(2026));
            $this->assertFalse($calendar->isHoliday('2026-06-24'));
            $this->assertSame(['year' => '2026', 'municipality' => '0308'], $client->lastQuery);
            $this->assertSame('cal_teste', $client->lastKey);

            // Cached: a new calendar does not ask again.
            (new HolidayCalendar($client))->holidays(2026);
            $this->assertSame(1, $client->calls);

            // A failure: the local holidays, and no new attempt for a while.
            $failing = new FakeCalendasClient(null);
            $this->assertContains('2027-06-24', (new HolidayCalendar($failing))->holidays(2027));
            (new HolidayCalendar($failing))->holidays(2027);
            $this->assertSame(1, $failing->calls);
        });
    }

}

/**
 * Calendas client that answers a fixed body (or fails) and records the calls.
 */
class FakeCalendasClient extends CalendasClient {

/**
 * Calls made.
 *
 * @var int
 */
    public int $calls = 0;

/**
 * Query string of the last call.
 *
 * @var array
 */
    public array $lastQuery = [];

/**
 * Key of the last call.
 *
 * @var string
 */
    public string $lastKey = '';

/**
 * Constructor.
 *
 * @param string|null $body Body answered (null: a failure).
 */
    public function __construct(private ?string $body) {
    }

/**
 * Answers the fixed body.
 *
 * @param string $url URL.
 * @param string $apiKey Key.
 * @param int $timeout Seconds.
 * @return string|null
 */
    protected function fetch(string $url, string $apiKey, int $timeout): ?string {
        $this->calls++;
        parse_str((string)parse_url($url, PHP_URL_QUERY), $this->lastQuery);
        $this->lastKey = $apiKey;

        return $this->body;
    }

}
