<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Transit\Service;

use App\Core\Calendar\BusinessDays;
use App\Core\Features\Features;
use Nata\Core\Configure;
use Nata\Log\Log;
use Nata\ORM\TableRegistry;
use RuntimeException;
use Throwable;

/**
 * The import of the next buses and trains of the current tenant (job
 * transit.gtfs of imports_run, and at once when the junta changes the
 * networks or the stops).
 *
 * A freguesia uses one or more of Transit.networks (buses and trains
 * together; only feeds whose licence allows this use, or that the operator
 * decided to use, with the attribution they ask for). Each GTFS ZIP is found
 * in the catalogue of the publisher (CKAN package_show: the newest ZIP
 * resource, as the address changes every year) or given directly, downloaded
 * by the server into a cache shared by the freguesias (TMP/transit/,
 * Transit.cacheHours) and read by GtfsFeed. Kept per tenant and network: the
 * stops of the network (to choose from) and the departures of the chosen
 * ones for Transit.days days, written as a new batch; the site reads the
 * batch named in the network's state (feature configuration), which changes
 * only when the new one is complete, so a failure (the source down, a broken
 * file) leaves the last good departures, with their date. Each network is
 * imported on its own: one failing never stops the others.
 *
 * The feature configuration: networks (keys, in order), default_stops (key
 * => stop codes chosen when they first come in, as the seed of a
 * demonstration says) and state (key => batch, imported_at, valid_until,
 * error, error_at). The older form (one network, its state at the top and a
 * list of default_stops) is still read.
 */
class TransitImport {

/**
 * Keys of the older configuration (one network).
 *
 * @var array<int, string>
 */
    private const LEGACY_KEYS = ['network', 'batch', 'imported_at', 'valid_until', 'error', 'error_at'];

/**
 * The networks offered: key => definition.
 *
 * @return array<string, array{label: string, mode?: string, package?: string, zip?: string, source: string, sourceUrl: string, licence: string, licenceUrl: string, accents?: bool, routeNames?: array<string, string>}>
 */
    public static function networks(): array {
        return (array)Configure::read('Transit.networks');
    }

/**
 * The configuration of the current tenant: the networks used (only those
 * still offered), the stops chosen when they first come in and the state of
 * each network's import.
 *
 * @return array{networks: array<int, string>, default_stops: array<string, array<int, string>>, state: array<string, array{batch: string|null, imported_at: string|null, valid_until: string|null, error: string|null, error_at: string|null}>}
 */
    public static function settings(): array {
        $config = Features::config('transit');
        $offered = self::networks();
        $keys = isset($config['networks']) && is_array($config['networks']) ? array_map('strval', $config['networks']) : [];
        $states = isset($config['state']) && is_array($config['state']) ? $config['state'] : [];
        $defaults = isset($config['default_stops']) && is_array($config['default_stops']) ? $config['default_stops'] : [];
        $legacy = (string)($config['network'] ?? '');
        if ($legacy !== '' && !in_array($legacy, $keys, true)) {
            array_unshift($keys, $legacy);
            $states[$legacy] ??= array_intersect_key($config, array_flip(['batch', 'imported_at', 'valid_until', 'error', 'error_at']));
        }
        if (array_is_list($defaults)) {
            $defaults = $keys === [] ? [] : [$keys[0] => $defaults];
        }
        $keys = array_values(array_unique(array_filter($keys, fn (string $key): bool => isset($offered[$key]))));
        $settings = ['networks' => $keys, 'default_stops' => [], 'state' => []];
        foreach ($keys as $key) {
            $state = is_array($states[$key] ?? null) ? $states[$key] : [];
            $settings['default_stops'][$key] = array_map('strval', (array)($defaults[$key] ?? []));
            foreach (['batch', 'imported_at', 'valid_until', 'error', 'error_at'] as $name) {
                $settings['state'][$key][$name] = isset($state[$name]) && $state[$name] !== '' ? (string)$state[$name] : null;
            }
        }

        return $settings;
    }

/**
 * The networks of the current tenant: key => definition plus its state.
 *
 * @return array<string, array>
 */
    public static function chosen(): array {
        $settings = self::settings();
        $offered = self::networks();
        $chosen = [];
        foreach ($settings['networks'] as $key) {
            $chosen[$key] = $offered[$key] + ['state' => $settings['state'][$key]];
        }

        return $chosen;
    }

/**
 * The mode of a network: 'rail' or 'bus' (the omission).
 *
 * @param array $network Definition (Transit.networks).
 * @return string
 */
    public static function mode(array $network): string {
        return ($network['mode'] ?? 'bus') === 'rail' ? 'rail' : 'bus';
    }

/**
 * The title of the page, from the networks of the current tenant: «Próximos
 * autocarros», «Próximos comboios» or both (menuTitle() for the menu).
 *
 * @return string
 */
    public static function title(): string {
        $modes = array_values(array_unique(array_map(fn (array $network): string => self::mode($network), self::chosen())));
        if ($modes === ['rail']) {
            return 'Próximos comboios';
        }

        return count($modes) > 1 ? 'Próximos autocarros e comboios' : 'Próximos autocarros';
    }

/**
 * The entry of the main menu, shorter than the title: «Autocarros»,
 * «Comboios» or «Autocarros e comboios».
 *
 * @return string
 */
    public static function menuTitle(): string {
        return mb_strtoupper(mb_substr(mb_substr(self::title(), mb_strlen('Próximos ')), 0, 1)) . mb_substr(self::title(), mb_strlen('Próximos ') + 1);
    }

/**
 * Changes the networks of the current tenant: the stops and departures of a
 * network left go (its codes mean nothing in the others); a new one starts
 * without state.
 *
 * @param array<int, string> $networks Keys of Transit.networks.
 * @return array<int, string> The networks added.
 */
    public static function saveNetworks(array $networks): array {
        $offered = self::networks();
        $keys = [];
        foreach (array_keys($offered) as $key) {
            if (in_array((string)$key, array_map('strval', $networks), true)) {
                $keys[] = (string)$key;
            }
        }
        $settings = self::settings();
        foreach (array_diff($settings['networks'], $keys) as $removed) {
            TableRegistry::get('Transit.TransitDepartures')->deleteAll(['network' => $removed]);
            TableRegistry::get('Transit.TransitStops')->deleteAll(['network' => $removed]);
            unset($settings['state'][$removed]);
        }
        $added = array_values(array_diff($keys, $settings['networks']));
        $settings['networks'] = $keys;
        self::_writeConfig($settings);

        return $added;
    }

/**
 * Imports the networks of the current tenant (or one of them).
 *
 * @param string|null $only Key of the one network to import.
 * @return string|null Summary for the log (null: no network).
 */
    public static function run(?string $only = null): ?string {
        $chosen = self::chosen();
        if ($only !== null) {
            $chosen = array_intersect_key($chosen, [$only => true]);
        }
        if ($chosen === []) {
            return null;
        }
        $summaries = [];
        foreach ($chosen as $key => $network) {
            $summary = self::_runNetwork((string)$key, $network);
            $summaries[] = count($chosen) > 1 ? $network['label'] . ': ' . $summary : $summary;
        }

        return implode('; ', $summaries);
    }

/**
 * The labels of the networks of the current tenant whose last import failed.
 *
 * @return array<string, string> key => label.
 */
    public static function failed(): array {
        $failed = [];
        foreach (self::chosen() as $key => $network) {
            if ($network['state']['error'] !== null) {
                $failed[(string)$key] = (string)$network['label'];
            }
        }

        return $failed;
    }

/**
 * Imports one network.
 *
 * @param string $key Key.
 * @param array $network Definition.
 * @return string Summary («N paragens, M partidas» or «Erro: …»).
 */
    private static function _runNetwork(string $key, array $network): string {
        try {
            $accents = empty($network['accents']) ? [] : (array)require dirname(__DIR__, 2) . DS . 'config' . DS . 'accents.php';
            $feed = new GtfsFeed(self::download($network), (int)Configure::read('Transit.maxEntryBytes'), $accents);
            $stops = self::_syncStops($feed, $key);
            $departures = self::_writeDepartures($feed, $key);
            self::_saveState($key, ['valid_until' => $feed->validUntil(), 'error' => null, 'error_at' => null]);

            return sprintf('%d paragens, %d partidas', $stops, $departures);
        } catch (Throwable $throwable) {
            Log::write('warning', sprintf('Transit: import of %s failed: %s', $key, $throwable->getMessage()));
            self::_saveState($key, ['error' => mb_substr($throwable->getMessage(), 0, 300), 'error_at' => gmdate('Y-m-d H:i:s')]);

            return 'Erro: ' . $throwable->getMessage();
        }
    }

/**
 * The GTFS ZIP of a network, from the cache or downloaded.
 *
 * @param array $network Definition (Transit.networks).
 * @return string Path of the ZIP.
 * @throws \RuntimeException The catalogue or the file could not be read.
 */
    public static function download(array $network): string {
        $url = isset($network['zip']) && $network['zip'] !== '' ? (string)$network['zip'] : self::_zipUrl((string)($network['package'] ?? ''));
        $folder = TMP . 'transit' . DS;
        $path = $folder . sha1($url) . '.zip';
        $maxAge = max(1, (int)Configure::read('Transit.cacheHours')) * 3600;
        if (is_file($path) && filemtime($path) > time() - $maxAge) {
            return $path;
        }
        if (!is_dir($folder) && !mkdir($folder, 0770, true) && !is_dir($folder)) {
            throw new RuntimeException('The download folder of the GTFS feeds cannot be created.');
        }
        $partial = $path . '.' . bin2hex(random_bytes(4)) . '.part';
        $handle = fopen($partial, 'wb');
        if ($handle === false) {
            throw new RuntimeException('The GTFS feed cannot be written.');
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, self::_curlOptions($url) + [CURLOPT_FILE => $handle, CURLOPT_MAXFILESIZE => (int)Configure::read('Transit.maxDownloadBytes')]);
        $ok = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        fclose($handle);
        if ($ok !== true || ($status !== 0 && ($status < 200 || $status >= 300)) || filesize($partial) === 0) {
            @unlink($partial);
            throw new RuntimeException(sprintf('The GTFS feed could not be downloaded (%s).', $url));
        }
        rename($partial, $path);

        return $path;
    }

/**
 * The address of the newest ZIP of a CKAN package (package_show).
 *
 * @param string $packageUrl Address of package_show.
 * @return string
 * @throws \RuntimeException No catalogue or no ZIP in it.
 */
    private static function _zipUrl(string $packageUrl): string {
        if ($packageUrl === '') {
            throw new RuntimeException('The network has no catalogue nor file.');
        }
        $curl = curl_init($packageUrl);
        curl_setopt_array($curl, self::_curlOptions($packageUrl) + [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Accept: application/json']]);
        $body = curl_exec($curl);
        curl_close($curl);
        $data = is_string($body) ? json_decode($body, true) : null;
        $resources = is_array($data) && isset($data['result']['resources']) && is_array($data['result']['resources']) ? $data['result']['resources'] : null;
        if ($resources === null) {
            throw new RuntimeException(sprintf('The catalogue of the network could not be read (%s).', $packageUrl));
        }
        $newest = null;
        $newestDate = '';
        $scheme = (string)parse_url($packageUrl, PHP_URL_SCHEME);
        foreach ($resources as $resource) {
            $url = is_array($resource) ? (string)($resource['url'] ?? '') : '';
            $isZip = strtoupper((string)($resource['format'] ?? '')) === 'ZIP' || preg_match('/\.zip$/i', (string)parse_url($url, PHP_URL_PATH));
            if (!$isZip || parse_url($url, PHP_URL_SCHEME) !== $scheme) {
                continue;
            }
            $date = (string)(($resource['last_modified'] ?? '') ?: ($resource['created'] ?? ''));
            if ($newest === null || $date > $newestDate) {
                $newest = $url;
                $newestDate = $date;
            }
        }
        if ($newest === null) {
            throw new RuntimeException('The catalogue of the network has no GTFS file.');
        }

        return $newest;
    }

/**
 * Options of curl: HTTPS only (and local files when Transit.allowFileUrls,
 * for the tests), the timeout, no redirect to another protocol.
 *
 * @param string $url Address.
 * @return array<int, mixed>
 * @throws \RuntimeException Another protocol.
 */
    private static function _curlOptions(string $url): array {
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        $protocols = CURLPROTO_HTTPS;
        if ($scheme === 'file' && Configure::read('Transit.allowFileUrls')) {
            $protocols = CURLPROTO_FILE;
        } elseif ($scheme !== 'https') {
            throw new RuntimeException(sprintf('Only HTTPS addresses are read (%s).', $url));
        }
        $timeout = max(1, (int)Configure::read('Transit.timeout'));

        return [
            CURLOPT_PROTOCOLS => $protocols,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => 'JuntaAberta',
        ];
    }

/**
 * Brings the stops of one network of the tenant in line with the feed: only
 * the stops some line serves (a regional feed lists many more); new ones in
 * (chosen at once when their code is in the configuration's default_stops),
 * names, places, lines and mode updated; one no longer in the feed goes, or,
 * if chosen, stays marked as missing.
 *
 * @param \Transit\Service\GtfsFeed $feed Feed.
 * @param string $network Key of the network.
 * @return int Stops kept.
 */
    private static function _syncStops(GtfsFeed $feed, string $network): int {
        $table = TableRegistry::get('Transit.TransitStops');
        $served = $feed->servedStops();
        $stops = array_intersect_key($feed->stops(), $served);
        $defaults = array_fill_keys(self::settings()['default_stops'][$network] ?? [], true);
        $existing = [];
        foreach ($table->find()->andWhere(['TransitStops.network' => $network])->toArray() as $stop) {
            $existing[(string)$stop->stop_code] = $stop;
        }
        foreach ($stops as $code => $stop) {
            $values = [
                'name' => $stop['name'],
                'latitude' => $stop['latitude'],
                'longitude' => $stop['longitude'],
                'routes' => $served[$code]['routes'] === [] ? null : mb_strimwidth(implode(', ', $served[$code]['routes']), 0, 255, '…'),
                'mode' => $served[$code]['mode'],
                'missing' => 0,
            ];
            $current = $existing[(string)$code] ?? null;
            if ($current === null) {
                $table->save($values + ['network' => $network, 'stop_code' => (string)$code, 'selected' => isset($defaults[(string)$code]) ? 1 : 0]);
                continue;
            }
            $changed = (string)$current->name !== $values['name']
                || (string)$current->routes !== (string)$values['routes']
                || (string)$current->mode !== $values['mode']
                || (int)$current->missing !== 0
                || self::_coordinate($current->latitude) !== self::_coordinate($values['latitude'])
                || self::_coordinate($current->longitude) !== self::_coordinate($values['longitude']);
            if ($changed) {
                $table->updateAll($values, ['id' => (int)$current->id]);
            }
        }
        foreach ($existing as $code => $stop) {
            if (isset($stops[$code])) {
                continue;
            }
            if ((int)$stop->selected === 1) {
                $table->updateAll(['missing' => 1], ['id' => (int)$stop->id]);
            } else {
                $table->deleteAll(['id' => (int)$stop->id]);
            }
        }

        return count($stops);
    }

/**
 * Writes the departures of the chosen stops of one network as a new batch,
 * makes it the one the site reads and deletes the network's older ones.
 *
 * @param \Transit\Service\GtfsFeed $feed Feed.
 * @param string $network Key of the network.
 * @return int Departures written.
 */
    private static function _writeDepartures(GtfsFeed $feed, string $network): int {
        $codes = [];
        $stops = TableRegistry::get('Transit.TransitStops')->find()
            ->andWhere(['TransitStops.network' => $network, 'TransitStops.selected' => 1, 'TransitStops.missing' => 0])
            ->toArray();
        foreach ($stops as $stop) {
            $codes[] = (string)$stop->stop_code;
        }
        $departures = $feed->departures($codes, BusinessDays::today(), max(1, (int)Configure::read('Transit.days')));
        $batch = bin2hex(random_bytes(8));
        $table = TableRegistry::get('Transit.TransitDepartures');
        foreach ($departures as $departure) {
            $table->save($departure + ['network' => $network, 'batch' => $batch]);
        }
        self::_saveState($network, ['batch' => $batch, 'imported_at' => gmdate('Y-m-d H:i:s')]);
        $table->deleteAll(['network' => $network, 'batch !=' => $batch]);

        return count($departures);
    }

/**
 * A coordinate as compared (6 decimals), or null.
 *
 * @param mixed $value Value.
 * @return string|null
 */
    private static function _coordinate(mixed $value): ?string {
        return $value === null || $value === '' ? null : number_format((float)$value, 6, '.', '');
    }

/**
 * Writes values into the state of one network (the rest stays).
 *
 * @param string $network Key of the network.
 * @param array $values Values.
 * @return void
 */
    private static function _saveState(string $network, array $values): void {
        $settings = self::settings();
        if (!in_array($network, $settings['networks'], true)) {
            return;
        }
        $settings['state'][$network] = $values + $settings['state'][$network];
        self::_writeConfig($settings);
    }

/**
 * Writes the configuration in its current form: the older keys go, any
 * other key of the feature's configuration stays.
 *
 * @param array $settings Settings (settings()).
 * @return void
 */
    private static function _writeConfig(array $settings): void {
        $config = array_diff_key(Features::config('transit'), array_flip(self::LEGACY_KEYS));
        $config['networks'] = array_values($settings['networks']);
        $config['default_stops'] = array_intersect_key($settings['default_stops'], array_flip($settings['networks']));
        $config['state'] = array_intersect_key($settings['state'], array_flip($settings['networks']));
        Features::set('transit', Features::enabled('transit'), $config);
    }

}
