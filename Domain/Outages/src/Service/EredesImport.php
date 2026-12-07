<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Outages\Service;

use App\Core\Features\Features;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\ORM\Entity;
use Normalizer;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * The planned electricity interruptions of E-REDES in the current freguesia,
 * from its open data (EredesClient), as outages waiting for the junta's
 * approval.
 *
 * E-REDES publishes one record per postcode: the records with the same start
 * and end are one outage, its area the streets of the freguesia with those
 * postcodes (Streets) and the postcodes. A new outage arrives hidden
 * ('pending'); the junta approves it (published, and emailed if it chooses)
 * or dismisses it (stays hidden: the next import does not bring it back).
 * While pending, an outage follows E-REDES (new postcodes) and goes away when
 * E-REDES no longer lists it; once reviewed, only the junta changes it. An
 * approved outage E-REDES no longer lists is flagged in the management
 * (noLongerListed()): it may have been postponed or cancelled.
 *
 * Settings (configuration of the feature 'outages'): eredes_municipality and
 * eredes_parish, as E-REDES writes them; eredes_imported_at, the last import.
 */
class EredesImport {

/**
 * Value of outages.source.
 *
 * @var string
 */
    public const SOURCE = 'eredes';

/**
 * Value of outages.operator.
 *
 * @var string
 */
    public const OPERATOR = 'E-REDES';

/**
 * Page of E-REDES on the planned interruptions (outages.source_url): where
 * each customer checks a postcode.
 *
 * @var string
 */
    public const INFO_URL = 'https://www.e-redes.pt/pt-pt/podemos-ajudar/interrupcoes-programadas';

/**
 * Attribution required by the licence (CC BY 4.0).
 *
 * @var string
 */
    public const ATTRIBUTION = 'E-REDES, Portal de Dados Abertos (CC BY 4.0)';

/**
 * Review states of an imported outage: value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const REVIEWS = [
        'pending' => 'Por aprovar',
        'approved' => 'Aprovado',
        'dismissed' => 'Recusado',
    ];

/**
 * Time zone of the dates of E-REDES.
 *
 * @var string
 */
    private const LOCAL_ZONE = 'Europe/Lisbon';

/**
 * Client of the open data.
 *
 * @var \Domain\Outages\Service\EredesClient
 */
    private EredesClient $_client;

/**
 * Constructor.
 *
 * @param \Domain\Outages\Service\EredesClient|null $client Client (another one in the tests).
 */
    public function __construct(?EredesClient $client = null) {
        $this->_client = $client ?? new EredesClient();
    }

/**
 * Concelho and freguesia of the current tenant, as E-REDES writes them.
 *
 * @return array{municipality: string, parish: string, imported_at: string|null}
 */
    public static function settings(): array {
        $config = Features::config('outages');

        return [
            'municipality' => trim((string)($config['eredes_municipality'] ?? '')),
            'parish' => trim((string)($config['eredes_parish'] ?? '')),
            'imported_at' => isset($config['eredes_imported_at']) ? (string)$config['eredes_imported_at'] : null,
        ];
    }

/**
 * Whether the current tenant imports from E-REDES.
 *
 * @return bool
 */
    public static function configured(): bool {
        $settings = self::settings();

        return $settings['municipality'] !== '' && $settings['parish'] !== '';
    }

/**
 * Saves the concelho and the freguesia of the current tenant (empty: no
 * import).
 *
 * @param string $municipality Concelho.
 * @param string $parish Freguesia.
 * @return void
 */
    public static function saveSettings(string $municipality, string $parish): void {
        $config = Features::config('outages');
        $config['eredes_municipality'] = trim($municipality);
        $config['eredes_parish'] = trim($parish);
        Features::set('outages', Features::enabled('outages'), $config);
    }

/**
 * A name compared without case, accents' composition nor extra spaces.
 *
 * @param string $name Name.
 * @return string
 */
    public static function normalize(string $name): string {
        if (class_exists(Normalizer::class)) {
            $name = (string)Normalizer::normalize($name, Normalizer::FORM_C);
        }

        return mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $name)));
    }

/**
 * Imports the outages of the current tenant.
 *
 * @return array{created: int, updated: int, removed: int}|null Counts, or null when not configured.
 * @throws \RuntimeException E-REDES did not answer (nothing changed).
 */
    public function run(): ?array {
        $settings = self::settings();
        if (!self::configured()) {
            return null;
        }
        $records = $this->_client->records($settings['municipality']);
        if ($records === null) {
            throw new RuntimeException('E-REDES não respondeu.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $counts = ['created' => 0, 'updated' => 0, 'removed' => 0];
        $table = TableRegistry::get('Outages.Outages');
        foreach ($this->_outages($records, $settings['parish']) as $key => $outage) {
            if ($outage['ends_at'] < $now) {
                continue;
            }
            $existing = $table->find()->where(['Outages.source' => self::SOURCE, 'Outages.source_key' => $key])->first();
            if ($existing === null) {
                $table->save([
                    'kind' => 'electricity',
                    'area' => self::area($outage['postcodes']),
                    'starts_at' => $outage['starts_at'],
                    'ends_at' => $outage['ends_at'],
                    'operator' => self::OPERATOR,
                    'source_url' => self::INFO_URL,
                    'notes' => null,
                    'published' => 0,
                    'source' => self::SOURCE,
                    'source_key' => $key,
                    'review' => 'pending',
                    'source_seen_at' => $now,
                ]);
                $counts['created']++;
                continue;
            }
            $changes = ['source_seen_at' => $now];
            $area = self::area($outage['postcodes']);
            if ($existing->review === 'pending' && $area !== (string)$existing->area) {
                $changes['area'] = $area;
                $counts['updated']++;
            }
            $table->updateAll($changes, ['id' => (int)$existing->id]);
        }

        // Pending ones E-REDES no longer lists (or already over) go away.
        $counts['removed'] = (int)$table->deleteAll([
            'source' => self::SOURCE,
            'review' => 'pending',
            'OR' => [
                'source_seen_at IS' => null,
                'source_seen_at <' => $now,
                'ends_at <' => $now,
            ],
        ]);

        $config = Features::config('outages');
        $config['eredes_imported_at'] = $now;
        Features::set('outages', Features::enabled('outages'), $config);

        return $counts;
    }

/**
 * Whether an approved imported outage is no longer listed by E-REDES (not
 * seen by the last import) and not over yet.
 *
 * @param \Nata\ORM\Entity $outage Outage.
 * @return bool
 */
    public static function noLongerListed(Entity $outage): bool {
        $importedAt = self::settings()['imported_at'];
        if ($outage->source !== self::SOURCE || $outage->review !== 'approved' || $importedAt === null) {
            return false;
        }
        if ($outage->ends_at !== null && self::utc($outage->ends_at) < gmdate('Y-m-d H:i:s')) {
            return false;
        }

        return $outage->source_seen_at === null || self::utc($outage->source_seen_at) < $importedAt;
    }

/**
 * Area of an outage: the streets of the freguesia with those postcodes and
 * the postcodes.
 *
 * @param array<int, string> $postcodes Postcodes (NNNN-NNN), sorted.
 * @return string
 */
    public static function area(array $postcodes): string {
        $streets = [];
        if ($postcodes !== []) {
            foreach (TableRegistry::get('Streets.Streets')->find()->where(['Streets.postal_code IN' => $postcodes])->order(['Streets.name' => 'ASC'])->toArray() as $street) {
                $streets[(string)$street->name] = true;
            }
        }
        $label = count($postcodes) === 1 ? 'Código postal: ' : 'Códigos postais: ';
        $text = $label . implode(', ', $postcodes) . '.';

        return $streets === [] ? $text : 'Ruas: ' . implode(', ', array_keys($streets)) . '. ' . $text;
    }

/**
 * The records of the freguesia as outages: key => starts_at, ends_at (UTC)
 * and postcodes.
 *
 * @param array<int, array> $records Records of the concelho.
 * @param string $parish Freguesia, as E-REDES writes it.
 * @return array<string, array{starts_at: string, ends_at: string, postcodes: array<int, string>}>
 */
    private function _outages(array $records, string $parish): array {
        $wanted = self::normalize($parish);
        $outages = [];
        foreach ($records as $record) {
            if (self::normalize((string)($record['parish'] ?? '')) !== $wanted) {
                continue;
            }
            if (array_key_exists('interrupcao_programada', $record) && (int)$record['interrupcao_programada'] !== 1) {
                continue;
            }
            $startsAt = self::localToUtc((string)($record['startdatetime'] ?? ''));
            $endsAt = self::localToUtc((string)($record['enddatetime'] ?? ''));
            $postcode = trim((string)($record['zipcode'] ?? ''));
            if ($startsAt === null || $endsAt === null || $endsAt <= $startsAt) {
                continue;
            }
            $key = hash('sha256', $startsAt . '|' . $endsAt);
            $outages[$key] ??= ['starts_at' => $startsAt, 'ends_at' => $endsAt, 'postcodes' => []];
            if (preg_match('/^\d{4}-\d{3}$/', $postcode)) {
                $outages[$key]['postcodes'][$postcode] = $postcode;
            }
        }
        foreach ($outages as &$outage) {
            $outage['postcodes'] = array_values($outage['postcodes']);
            sort($outage['postcodes']);
        }

        return $outages;
    }

/**
 * A local date and time of E-REDES ("2026-12-09T04:00:29") in UTC, to the
 * minute.
 *
 * @param string $value Value.
 * @return string|null Y-m-d H:i:s, or null if not a date.
 */
    public static function localToUtc(string $value): ?string {
        if (!preg_match('/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2})/', $value, $matches)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $matches[1] . ' ' . $matches[2], new DateTimeZone(self::LOCAL_ZONE));
        if ($date === false) {
            return null;
        }

        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

/**
 * A stored date as a UTC string comparable with gmdate().
 *
 * @param mixed $value Date (string or DateTimeInterface).
 * @return string
 */
    private static function utc($value): string {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        }

        return (string)$value;
    }

}
