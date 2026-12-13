<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Weather\Service;

use App\Core\Cache\TenantCache;
use App\Core\Streets\StreetMap;
use App\Core\Tenancy\TenantContext;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Nata\Core\Configure;

/**
 * The weather of the tenant's concelho, from IPMA: the forecast of the
 * district's forecast location, the weather warnings in force for its warning
 * area and the rural fire danger of the concelho (which says when burning is
 * forbidden). Everything comes from tenants.concelho_code (INE code, the
 * same as IPMA's DICO): nothing to configure. Kept in the tenant's cache for
 * Weather.cacheSeconds; when IPMA fails, it is not asked again for
 * Weather.retryAfter seconds and the section is hidden.
 */
class LocalWeather {

/**
 * IPMA's weather types: id => description (pt-PT).
 *
 * @var array<int, string>
 */
    public const WEATHER_TYPES = [
        1 => 'Céu limpo',
        2 => 'Céu pouco nublado',
        3 => 'Céu parcialmente nublado',
        4 => 'Céu muito nublado',
        5 => 'Céu nublado por nuvens altas',
        6 => 'Aguaceiros',
        7 => 'Aguaceiros fracos',
        8 => 'Aguaceiros fortes',
        9 => 'Chuva',
        10 => 'Chuva fraca ou chuvisco',
        11 => 'Chuva forte',
        12 => 'Períodos de chuva',
        13 => 'Períodos de chuva fraca',
        14 => 'Períodos de chuva forte',
        15 => 'Chuvisco',
        16 => 'Neblina',
        17 => 'Nevoeiro ou nuvens baixas',
        18 => 'Neve',
        19 => 'Trovoada',
        20 => 'Aguaceiros e possibilidade de trovoada',
        21 => 'Granizo',
        22 => 'Geada',
        23 => 'Chuva e possibilidade de trovoada',
        24 => 'Nebulosidade convectiva',
        25 => 'Céu com períodos de muito nublado',
        26 => 'Nevoeiro',
        27 => 'Céu nublado',
        28 => 'Aguaceiros de neve',
        29 => 'Chuva e neve',
        30 => 'Chuva e neve',
    ];

/**
 * The sky of each of IPMA's weather types: one value, one icon
 * (shared/_icon.tpl `sky-<value>`). Only the type decides it, never the
 * probability of rain, which is a field of its own.
 *
 * @var array<int, string>
 */
    public const SKIES = [
        1 => 'clear', 2 => 'partly_cloudy', 3 => 'partly_cloudy', 4 => 'cloudy', 5 => 'partly_cloudy',
        6 => 'showers', 7 => 'showers', 8 => 'showers', 9 => 'rain', 10 => 'rain', 11 => 'rain',
        12 => 'rain', 13 => 'rain', 14 => 'rain', 15 => 'rain', 16 => 'fog', 17 => 'fog', 18 => 'snow',
        19 => 'thunder', 20 => 'thunder', 21 => 'showers', 22 => 'clear', 23 => 'thunder', 24 => 'cloudy',
        25 => 'cloudy', 26 => 'fog', 27 => 'cloudy', 28 => 'snow', 29 => 'snow', 30 => 'snow',
    ];

/**
 * The sky when IPMA gives no type (0, -99): the cloud.
 *
 * @var string
 */
    public const SKY_UNKNOWN = 'cloudy';

/**
 * IPMA's warning areas (idAreaAviso): the 18 districts of the mainland and
 * the areas of the islands, as the page names them («distrito de Braga»).
 *
 * @var array<string, string>
 */
    public const WARNING_AREAS = [
        'AVR' => 'distrito de Aveiro', 'BJA' => 'distrito de Beja', 'BRG' => 'distrito de Braga',
        'BGC' => 'distrito de Bragança', 'CBO' => 'distrito de Castelo Branco', 'CBR' => 'distrito de Coimbra',
        'EVR' => 'distrito de Évora', 'FAR' => 'distrito de Faro', 'GDA' => 'distrito da Guarda',
        'LRA' => 'distrito de Leiria', 'LSB' => 'distrito de Lisboa', 'PTG' => 'distrito de Portalegre',
        'PTO' => 'distrito do Porto', 'STM' => 'distrito de Santarém', 'STB' => 'distrito de Setúbal',
        'VCT' => 'distrito de Viana do Castelo', 'VRL' => 'distrito de Vila Real', 'VIS' => 'distrito de Viseu',
        'MCN' => 'costa norte da Madeira', 'MCS' => 'costa sul da Madeira', 'MRM' => 'regiões montanhosas da Madeira',
        'MPS' => 'Porto Santo', 'AOC' => 'grupo ocidental dos Açores', 'ACE' => 'grupo central dos Açores',
        'AOR' => 'grupo oriental dos Açores',
    ];

/**
 * Wind directions of the stations (idDireccVento) in words.
 *
 * @var array<int, string>
 */
    public const WIND_DIRECTIONS = [
        1 => 'norte', 2 => 'nordeste', 3 => 'leste', 4 => 'sudeste', 5 => 'sul',
        6 => 'sudoeste', 7 => 'oeste', 8 => 'noroeste', 9 => 'norte',
    ];

/**
 * Levels of the weather warnings shown (green is "no warning"): value =>
 * label, from the mildest.
 *
 * @var array<string, string>
 */
    public const WARNING_LEVELS = [
        'yellow' => 'Amarelo',
        'orange' => 'Laranja',
        'red' => 'Vermelho',
    ];

/**
 * Levels of the rural fire danger: value => label.
 *
 * @var array<int, string>
 */
    public const FIRE_LEVELS = [
        1 => 'Reduzido',
        2 => 'Moderado',
        3 => 'Elevado',
        4 => 'Muito elevado',
        5 => 'Máximo',
    ];

/**
 * Fire danger from which burning is forbidden.
 *
 * @var int
 */
    public const FIRE_BURNING_FORBIDDEN = 4;

/**
 * Client of IPMA.
 *
 * @var \Weather\Service\IpmaClient
 */
    private IpmaClient $_client;

/**
 * Constructor.
 *
 * @param \Weather\Service\IpmaClient|null $client Client (a fake one in the tests).
 */
    public function __construct(?IpmaClient $client = null) {
        $this->_client = $client ?? new IpmaClient();
    }

/**
 * The weather of the current tenant, from the cache or from IPMA; null when
 * the tenant has no concelho or IPMA has nothing.
 *
 * @return array|null
 */
    public function forCurrentTenant(): ?array {
        $concelho = trim((string)TenantContext::current()->concelho_code);
        if (!preg_match('/^\d{4}$/', $concelho)) {
            return null;
        }
        $cached = TenantCache::read('weather');
        $now = time();
        if (is_array($cached) && ($cached['concelho'] ?? '') === $concelho) {
            $age = $now - (int)$cached['at'];
            $limit = $cached['data'] === null ? (int)Configure::read('Weather.retryAfter') : (int)Configure::read('Weather.cacheSeconds');
            if ($age < $limit) {
                return $cached['data'];
            }
        }
        $map = StreetMap::current();
        $point = $map === null ? null : [((float)$map->min_latitude + (float)$map->max_latitude) / 2, ((float)$map->min_longitude + (float)$map->max_longitude) / 2];
        $data = $this->build($concelho, null, $point);
        TenantCache::write('weather', ['concelho' => $concelho, 'at' => $now, 'data' => $data]);

        return $data;
    }

/**
 * The weather of a concelho, asked to IPMA now.
 *
 * @param string $concelho INE code of the concelho (4 digits, DDCC).
 * @param \DateTimeImmutable|null $now Now (for the tests).
 * @param array{0: float, 1: float}|null $point Latitude and longitude of the freguesia (the centre of its
 *   map); without it, those of IPMA's forecast location.
 * @return array{place: string|null, current: array|null, forecast: array, warnings: array, alerts: array, fire: array|null, fire_tomorrow: array|null}|null
 */
    public function build(string $concelho, ?DateTimeImmutable $now = null, ?array $point = null): ?array {
        $lisbon = new DateTimeZone('Europe/Lisbon');
        $now = ($now ?? new DateTimeImmutable('now'))->setTimezone($lisbon);
        $location = $this->_location((int)substr($concelho, 0, 2), (int)substr($concelho, 2, 2));

        $forecast = [];
        if ($location !== null) {
            foreach ((array)($this->_client->forecast((int)$location['globalIdLocal'])['data'] ?? []) as $day) {
                if ((string)($day['forecastDate'] ?? '') < $now->format('Y-m-d')) {
                    continue;
                }
                $type = (int)($day['idWeatherType'] ?? 0);
                $forecast[] = [
                    'date' => (string)$day['forecastDate'],
                    'min' => (int)round((float)($day['tMin'] ?? 0)),
                    'max' => (int)round((float)($day['tMax'] ?? 0)),
                    'type' => $type,
                    'sky' => self::sky($type),
                    'description' => self::WEATHER_TYPES[$type] ?? null,
                    'rain' => (int)round((float)($day['precipitaProb'] ?? 0)),
                    // 1 weak, 2 moderate, 3 strong (from about 36 km/h), 4 very strong.
                    'wind_class' => (int)($day['classWindSpeed'] ?? 0),
                ];
            }
        }

        $warnings = [];
        if ($location !== null && !empty($location['idAreaAviso'])) {
            $levels = array_keys(self::WARNING_LEVELS);
            foreach ((array)$this->_client->warnings() as $warning) {
                $level = (string)($warning['awarenessLevelID'] ?? '');
                if (($warning['idAreaAviso'] ?? '') !== $location['idAreaAviso'] || !in_array($level, $levels, true)) {
                    continue;
                }
                $start = $this->_utc((string)($warning['startTime'] ?? ''), $lisbon);
                $end = $this->_utc((string)($warning['endTime'] ?? ''), $lisbon);
                if ($end === null || $end < $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')) {
                    continue;
                }
                $warnings[] = [
                    'type' => (string)($warning['awarenessTypeName'] ?? ''),
                    'level' => $level,
                    'label' => self::WARNING_LEVELS[$level],
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'text' => trim((string)($warning['text'] ?? '')),
                ];
            }
            usort($warnings, fn (array $first, array $second) => [array_search($second['level'], $levels, true), $first['starts_at']] <=> [array_search($first['level'], $levels, true), $second['starts_at']]);
        }

        if ($point === null && $location !== null && isset($location['latitude'], $location['longitude'])) {
            $point = [(float)$location['latitude'], (float)$location['longitude']];
        }
        $current = $point === null ? null : self::nearestObservation((array)($this->_client->observations()['features'] ?? []), $point[0], $point[1], $now);

        $fire = $this->_fire($concelho, 0);
        $fireTomorrow = $this->_fire($concelho, 1);
        if ($current === null && $forecast === [] && $warnings === [] && $fire === null && $fireTomorrow === null) {
            return null;
        }

        return [
            'place' => $location === null ? null : (string)$location['local'],
            // Where the warnings are from: IPMA issues them by district (or island group).
            'area' => $location === null ? null : (self::WARNING_AREAS[(string)($location['idAreaAviso'] ?? '')] ?? null),
            'point' => $point,
            'current' => $current,
            'forecast' => $forecast,
            'warnings' => $warnings,
            // Orange and red: the alert band of the home page.
            'alerts' => array_values(array_filter($warnings, fn (array $warning) => $warning['level'] !== 'yellow')),
            'fire' => $fire,
            'fire_tomorrow' => $fireTomorrow,
        ];
    }

/**
 * The temperature now: the latest measurement, of the last
 * Weather.observationMaxHours, of the nearest station (up to
 * Weather.stationMaxKm away) that measured it. A station without the
 * temperature (-99) is skipped, so the next nearest one is used.
 *
 * @param array $features Features of IpmaClient::observations().
 * @param float $latitude Latitude of the freguesia.
 * @param float $longitude Longitude of the freguesia.
 * @param \DateTimeImmutable $now Now.
 * @return array{temperature: float, station: string, observed_at: string, km: float, humidity: int|null, wind_kmh: int|null, wind_direction: string|null}|null observed_at in UTC.
 */
    public static function nearestObservation(array $features, float $latitude, float $longitude, DateTimeImmutable $now): ?array {
        $oldest = $now->setTimezone(new DateTimeZone('UTC'))->modify(sprintf('-%d hours', (int)Configure::read('Weather.observationMaxHours')))->format('Y-m-d H:i:s');
        $best = null;
        foreach ($features as $feature) {
            $temperature = $feature['properties']['temperatura'] ?? null;
            $coordinates = $feature['geometry']['coordinates'] ?? null;
            if (!is_numeric($temperature) || (float)$temperature <= -99 || !is_array($coordinates) || count($coordinates) < 2) {
                continue;
            }
            $observedAt = str_replace('T', ' ', substr((string)($feature['properties']['time'] ?? ''), 0, 19));
            if ($observedAt < $oldest) {
                continue;
            }
            $km = self::distanceKm($latitude, $longitude, (float)$coordinates[1], (float)$coordinates[0]);
            if ($km > (float)Configure::read('Weather.stationMaxKm')) {
                continue;
            }
            // The nearest station; for the same one, its latest hour.
            if ($best === null || $km < $best['km'] - 0.001 || (abs($km - $best['km']) <= 0.001 && $observedAt > $best['observed_at'])) {
                $properties = $feature['properties'];
                $measured = fn (string $key): ?float => is_numeric($properties[$key] ?? null) && (float)$properties[$key] > -99 ? (float)$properties[$key] : null;
                $humidity = $measured('humidade');
                $wind = $measured('intensidadeVentoKM');
                $best = [
                    'temperature' => (float)$temperature,
                    'station' => (string)($properties['localEstacao'] ?? ''),
                    'observed_at' => $observedAt,
                    'km' => $km,
                    'humidity' => $humidity === null ? null : (int)round($humidity),
                    'wind_kmh' => $wind === null ? null : (int)round($wind),
                    'wind_direction' => self::WIND_DIRECTIONS[(int)($properties['idDireccVento'] ?? 0)] ?? null,
                ];
            }
        }

        return $best;
    }

/**
 * The sky of one of IPMA's weather types (SKIES): always exactly one.
 *
 * @param int $type idWeatherType.
 * @return string
 */
    public static function sky(int $type): string {
        return self::SKIES[$type] ?? self::SKY_UNKNOWN;
    }

/**
 * Distance between two points (haversine), in km.
 *
 * @param float $latitude1 Latitude of the first.
 * @param float $longitude1 Longitude of the first.
 * @param float $latitude2 Latitude of the second.
 * @param float $longitude2 Longitude of the second.
 * @return float
 */
    public static function distanceKm(float $latitude1, float $longitude1, float $latitude2, float $longitude2): float {
        $dLatitude = deg2rad($latitude2 - $latitude1);
        $dLongitude = deg2rad($longitude2 - $longitude1);
        $a = sin($dLatitude / 2) ** 2 + cos(deg2rad($latitude1)) * cos(deg2rad($latitude2)) * sin($dLongitude / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

/**
 * IPMA's forecast location of a concelho: the one of the concelho itself
 * when there is one (district capitals), else the district's first.
 *
 * @param int $district District (first two digits of the code).
 * @param int $concelho Concelho within the district (last two digits).
 * @return array|null
 */
    private function _location(int $district, int $concelho): ?array {
        $candidates = array_values(array_filter((array)($this->_client->locations()['data'] ?? []), fn ($location) => is_array($location) && (int)($location['idDistrito'] ?? 0) === $district));
        foreach ($candidates as $location) {
            if ((int)($location['idConcelho'] ?? 0) === $concelho) {
                return $location;
            }
        }

        return $candidates[0] ?? null;
    }

/**
 * Fire danger of a concelho on day 0 (today) or 1 (tomorrow).
 *
 * @param string $concelho INE code.
 * @param int $day 0 or 1.
 * @return array{level: int, label: string, date: string, burning_forbidden: bool}|null
 */
    private function _fire(string $concelho, int $day): ?array {
        $data = $this->_client->fireDanger($day);
        $level = (int)($data['local'][$concelho]['data']['rcm'] ?? 0);
        if (!isset(self::FIRE_LEVELS[$level])) {
            return null;
        }

        return [
            'level' => $level,
            'label' => self::FIRE_LEVELS[$level],
            'date' => (string)($data['dataPrev'] ?? ''),
            'burning_forbidden' => $level >= self::FIRE_BURNING_FORBIDDEN,
        ];
    }

/**
 * A local time of IPMA (Lisbon, no zone) as UTC, the way the dates are kept.
 *
 * @param string $value Time (Y-m-d\TH:i:s).
 * @param \DateTimeZone $lisbon Zone of IPMA's times.
 * @return string|null Y-m-d H:i:s (UTC).
 */
    private function _utc(string $value, DateTimeZone $lisbon): ?string {
        if ($value === '') {
            return null;
        }
        try {
            return (new DateTimeImmutable($value, $lisbon))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (Exception $exception) {
            return null;
        }
    }

/**
 * The item of the bar «agora» (App\Core\Home\NowBar): the temperature now
 * (nearestObservation()) and today's sky, from the forecast («12° pouco
 * nublado»; the forecast is on /tempo, where it links); without an
 * observation, today's lowest and highest. With a warning in force now (the
 * highest level first), the warning in place of the sky, which only screen
 * readers keep: «Aviso amarelo: chuva», until when.
 *
 * @param array $weather The weather (build()).
 * @param \DateTimeImmutable|null $now Now.
 * @return array|null Null without an observation nor a forecast for today.
 */
    public static function barItem(array $weather, ?DateTimeImmutable $now = null): ?array {
        $lisbon = new DateTimeZone('Europe/Lisbon');
        $now = ($now ?? new DateTimeImmutable('now'))->setTimezone($lisbon);
        $today = null;
        foreach ($weather['forecast'] as $day) {
            if ($day['date'] === $now->format('Y-m-d')) {
                $today = $day;
            }
        }
        $current = $weather['current'] ?? null;
        if ($today === null && $current === null) {
            return null;
        }
        $sky = ($today['description'] ?? null) === null ? null : mb_strtolower(preg_replace('/^Céu /u', '', (string)$today['description']));
        $utcNow = $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $warning = null;
        foreach ($weather['warnings'] as $candidate) {
            if ((string)$candidate['starts_at'] <= $utcNow && (string)$candidate['ends_at'] > $utcNow) {
                $warning = $candidate;
                break;
            }
        }
        $item = [
            'url' => '/tempo',
            // Today's sky (the warning has its own icon, in its badge).
            'icon' => $today === null ? 'weather' : 'sky-' . ($today['sky'] ?? self::sky((int)($today['type'] ?? 0))),
            'sr' => $current === null ? 'Tempo hoje: ' : 'Temperatura agora: ',
            'lead' => $current === null ? sprintf('%d° a %d°', $today['min'], $today['max']) : sprintf('%d°', (int)round((float)$current['temperature'])),
            'text' => $warning === null ? $sky : null,
            'sr_text' => $warning === null ? null : $sky,
            'label' => $current === null ? 'Tempo hoje' : 'Tempo agora',
            'mobile' => 'inline',
        ];
        if ($warning !== null) {
            $item['alert'] = [
                'level' => $warning['level'],
                'label' => sprintf('Aviso %s: %s', mb_strtolower($warning['label']), self::phenomenon((string)$warning['type'])),
                'until' => self::until((string)$warning['ends_at'], $now),
            ];
        }

        return $item;
    }

/**
 * A phenomenon of IPMA's warnings in a sentence: «chuva», «vento», «nevoeiro».
 *
 * @param string $type awarenessTypeName («Precipitação», «Vento», …).
 * @return string
 */
    public static function phenomenon(string $type): string {
        $type = trim($type);

        return $type === 'Precipitação' ? 'chuva' : mb_strtolower($type);
    }

/**
 * Until when, in a sentence: «até às 18h00», «até amanhã às 6h00», «até
 * sábado às 12h00».
 *
 * @param string $end End (UTC, "Y-m-d H:i:s").
 * @param \DateTimeImmutable $now Now (Lisbon).
 * @return string
 */
    public static function until(string $end, DateTimeImmutable $now): string {
        $local = (new DateTimeImmutable($end, new DateTimeZone('UTC')))->setTimezone($now->getTimezone());
        $time = $local->format('G\hi');
        $days = (int)$now->setTime(0, 0)->diff($local->setTime(0, 0))->format('%r%a');
        if ($days <= 0) {
            return 'até às ' . $time;
        }
        if ($days === 1) {
            return 'até amanhã às ' . $time;
        }
        $weekdays = [1 => 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado', 'domingo'];

        return 'até ' . $weekdays[(int)$local->format('N')] . ' às ' . $time;
    }

}
