<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Outages;

use App\Core\Features\Features;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Domain\Outages\Service\EredesClient;
use Domain\Outages\Service\EredesImport;
use Nata\ORM\TableRegistry;
use RuntimeException;
use TestCase\DatabaseTestCase;

/**
 * The import of the planned interruptions of E-REDES (answers with the shape
 * of the real ones, fictitious places): only the freguesia's records, one
 * outage per start and end with its postcodes and the streets of the
 * freguesia, waiting for approval; a pending one follows E-REDES and goes away
 * when no longer listed; a reviewed one is never changed nor brought back.
 */
class EredesImportTest extends DatabaseTestCase {

/**
 * Concelho, as E-REDES would write it.
 *
 * @var string
 */
    private const MUNICIPALITY = 'Concelho Exemplo';

/**
 * Freguesia, with the brackets the API cannot match exactly.
 *
 * @var string
 */
    private const PARISH = 'União das freguesias de Vale (Norte e Sul)';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the outages feature and a street with a postcode.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('cortes-eredes');
        $this->setFeatures($this->_tenant, ['outages' => true]);
        $this->withTenant($this->_tenant, function () {
            TableRegistry::get('Streets.Streets')->save(['name' => 'Rua da Escola', 'postal_code' => '0000-001', 'locality' => null]);
        });
    }

/**
 * Without the concelho and the freguesia, nothing is imported.
 *
 * @return void
 */
    public function testNotConfigured(): void {
        $this->withTenant($this->_tenant, function () {
            $this->assertFalse(EredesImport::configured());
            $this->assertNull((new EredesImport($this->_client([$this->_record('0000-001', 2, '09:00', '12:00')])))->run());
            $this->assertSame(0, TableRegistry::get('Outages.Outages')->find()->count());
        });
    }

/**
 * The records of the freguesia (any spacing and case of its name), grouped
 * by start and end, hidden and pending; another freguesia, an unscheduled
 * record and an outage already over are left out.
 *
 * @return void
 */
    public function testImportsThePendingOutages(): void {
        $this->withTenant($this->_tenant, function () {
            EredesImport::saveSettings(self::MUNICIPALITY, self::PARISH);
            $records = [
                $this->_record('0000-002', 2, '09:00', '12:00'),
                $this->_record('0000-001', 2, '09:00', '12:00', '  união das freguesias de  Vale (Norte e Sul) '),
                $this->_record('0000-003', 2, '09:00', '12:00'),
                $this->_record('0000-004', 3, '14:00', '16:30'),
                $this->_record('0000-009', 2, '09:00', '12:00', 'Outra Freguesia'),
                $this->_record('0000-008', 4, '09:00', '12:00', null, 0),
                $this->_record('0000-007', -2, '09:00', '12:00'),
            ];
            $this->assertSame(['created' => 2, 'updated' => 0, 'removed' => 0], (new EredesImport($this->_client($records)))->run());

            $outages = TableRegistry::get('Outages.Outages')->find()->order(['Outages.starts_at' => 'ASC'])->toArray();
            $this->assertCount(2, $outages);
            $this->assertSame('Ruas: Rua da Escola. Códigos postais: 0000-001, 0000-002, 0000-003.', $outages[0]->area);
            $this->assertSame('Código postal: 0000-004.', $outages[1]->area);
            foreach ($outages as $outage) {
                $this->assertSame(['electricity', 0, 'eredes', 'pending', 'E-REDES', EredesImport::INFO_URL], [$outage->kind, (int)$outage->published, $outage->source, $outage->review, $outage->operator, $outage->source_url]);
            }
            $this->assertSame([], TableRegistry::get('Outages.Outages')->find('current')->toArray(), 'Nothing on the site before the approval.');
            $this->assertNotNull(EredesImport::settings()['imported_at']);
        });
    }

/**
 * A pending outage follows E-REDES (new postcodes) and goes away when no
 * longer listed; an approved one keeps the junta's text and is flagged; a
 * dismissed one never comes back.
 *
 * @return void
 */
    public function testFollowsEredesUntilReviewed(): void {
        $this->withTenant($this->_tenant, function () {
            EredesImport::saveSettings(self::MUNICIPALITY, self::PARISH);
            $table = TableRegistry::get('Outages.Outages');
            $first = $this->_record('0000-002', 2, '09:00', '12:00');
            $second = $this->_record('0000-004', 3, '14:00', '16:30');
            $third = $this->_record('0000-005', 5, '08:00', '10:00');
            (new EredesImport($this->_client([$first, $second, $third])))->run();

            // A new postcode in the first (pending); the second approved and edited; the third dismissed.
            $byPostcode = fn (string $postcode) => $table->find()->where(['Outages.area LIKE' => '%' . $postcode . '%'])->first();
            $table->updateAll(['review' => 'approved', 'published' => 1, 'area' => 'Texto da junta.'], ['id' => (int)$byPostcode('0000-004')->id]);
            $table->updateAll(['review' => 'dismissed'], ['id' => (int)$byPostcode('0000-005')->id]);
            $counts = (new EredesImport($this->_client([$first, $this->_record('0000-006', 2, '09:00', '12:00'), $second, $third])))->run();
            $this->assertSame(['created' => 0, 'updated' => 1, 'removed' => 0], $counts);
            $this->assertSame('Códigos postais: 0000-002, 0000-006.', $byPostcode('0000-002')->area);
            $approved = $table->find()->where(['Outages.review' => 'approved'])->first();
            $this->assertSame('Texto da junta.', $approved->area);
            $this->assertFalse(EredesImport::noLongerListed($approved));
            $this->assertSame(1, $table->find()->where(['Outages.review' => 'dismissed'])->count(), 'Not brought back.');

            // E-REDES no longer lists the first two: the pending one goes, the approved one is flagged.
            sleep(1);
            $this->assertSame(['created' => 0, 'updated' => 0, 'removed' => 1], (new EredesImport($this->_client([$third])))->run());
            $this->assertSame(0, $table->find()->where(['Outages.review' => 'pending'])->count());
            $this->assertTrue(EredesImport::noLongerListed($table->find()->where(['Outages.review' => 'approved'])->first()));
            $this->assertSame(2, $table->find()->count());
        });
    }

/**
 * When E-REDES does not answer, nothing changes.
 *
 * @return void
 */
    public function testEredesDoesNotAnswer(): void {
        $this->withTenant($this->_tenant, function () {
            EredesImport::saveSettings(self::MUNICIPALITY, self::PARISH);
            (new EredesImport($this->_client([$this->_record('0000-002', 2, '09:00', '12:00')])))->run();
            try {
                (new EredesImport($this->_client(null)))->run();
                $this->fail('An exception was expected.');
            } catch (RuntimeException $exception) {
                $this->assertSame('E-REDES não respondeu.', $exception->getMessage());
            }
            $this->assertSame(1, TableRegistry::get('Outages.Outages')->find()->where(['Outages.review' => 'pending'])->count());
        });
    }

/**
 * The local times of E-REDES in UTC, to the minute (summer and winter), and
 * the paging of the client.
 *
 * @return void
 */
    public function testTimesAndPaging(): void {
        $this->assertSame('2027-07-01 08:00:00', EredesImport::localToUtc('2027-07-01T09:00:29'));
        $this->assertSame('2027-01-10 09:00:00', EredesImport::localToUtc('2027-01-10T09:00:00'));
        $this->assertNull(EredesImport::localToUtc('amanhã'));

        $records = [];
        for ($number = 1; $number <= 250; $number++) {
            $records[] = $this->_record(sprintf('0000-%03d', $number), 2, '09:00', '12:00');
        }
        $client = $this->_client($records);
        $this->assertCount(250, $client->records(self::MUNICIPALITY));
        $this->assertSame([0, 100, 200], $client->offsets);
        $this->assertStringContainsString('where=municipality%3D%22Concelho%20Exemplo%22', $client->urls[0]);
    }

/**
 * A record of E-REDES, $days from today, in local time.
 *
 * @param string $postcode Postcode.
 * @param int $days Days from today.
 * @param string $start Start (H:i).
 * @param string $end End (H:i).
 * @param string|null $parish Freguesia (the test's by default).
 * @param int $scheduled interrupcao_programada.
 * @return array
 */
    private function _record(string $postcode, int $days, string $start, string $end, ?string $parish = null, int $scheduled = 1): array {
        $day = (new DateTimeImmutable(sprintf('%+d days', $days), new DateTimeZone('Europe/Lisbon')))->format('Y-m-d');

        return [
            'zipcode' => $postcode,
            'municipality' => self::MUNICIPALITY,
            'parish' => $parish ?? self::PARISH,
            'startdatetime' => $day . 'T' . $start . ':29',
            'enddatetime' => $day . 'T' . $end . ':29',
            'durationallocation' => '180',
            'interrupcao_programada' => $scheduled,
            'updatedatetime' => date('Y-m-d'),
            'data' => $day,
        ];
    }

/**
 * A client answering with these records (pages of 100), or nothing.
 *
 * @param array<int, array>|null $records Records, or null when E-REDES does not answer.
 * @return \Domain\Outages\Service\EredesClient
 */
    private function _client(?array $records): EredesClient {
        return new class ($records) extends EredesClient {

            /**
             * Offsets asked.
             *
             * @var array<int, int>
             */
            public array $offsets = [];

            /**
             * URLs asked.
             *
             * @var array<int, string>
             */
            public array $urls = [];

            /**
             * Constructor.
             *
             * @param array<int, array>|null $records Records.
             */
            public function __construct(private ?array $records) {
            }

            /**
             * The page asked, from the records.
             *
             * @param string $url URL.
             * @param int $timeout Seconds.
             * @return string|null
             */
            protected function fetch(string $url, int $timeout): ?string {
                $this->urls[] = $url;
                if ($this->records === null) {
                    return null;
                }
                parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
                $offset = (int)($query['offset'] ?? 0);
                $limit = (int)($query['limit'] ?? 100);
                $this->offsets[] = $offset;

                return (string)json_encode(['total_count' => count($this->records), 'results' => array_slice($this->records, $offset, $limit)]);
            }

        };
    }

}
