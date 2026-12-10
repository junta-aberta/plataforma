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
 * The import of the next buses of the current tenant (job transit.gtfs of
 * imports_run, and at once when the junta changes the network or the stops).
 *
 * The network is one of Transit.networks (only feeds whose licence allows
 * this use, with the attribution they ask for). Its GTFS ZIP is found in the
 * catalogue of the publisher (CKAN package_show: the newest ZIP resource, as
 * the address changes every year) or given directly, downloaded by the server
 * into a cache shared by the freguesias (TMP/transit/, Transit.cacheHours) and
 * read by GtfsFeed. Kept per tenant: the stops of the network (to choose from)
 * and the departures of the chosen ones for Transit.days days, written as a
 * new batch; the site reads the batch named in the feature's configuration,
 * which changes only when the new one is complete, so a failure (the source
 * down, a broken file) leaves the last good departures, with their date.
 */
class TransitImport {

/**
 * The networks offered: key => definition.
 *
 * @return array<string, array{label: string, package?: string, zip?: string, source: string, sourceUrl: string, licence: string, licenceUrl: string}>
 */
    public static function networks(): array {
        return (array)Configure::read('Transit.networks');
    }

/**
 * The state of the current tenant: the network, the batch the site reads,
 * when it was imported, until when the schedule is valid, and the last error.
 *
 * @return array{network: string, batch: string|null, imported_at: string|null, valid_until: string|null, error: string|null, error_at: string|null}
 */
    public static function settings(): array {
        $config = Features::config('transit');
        $network = (string)($config['network'] ?? '');

        return [
            'network' => isset(self::networks()[$network]) ? $network : '',
            'batch' => isset($config['batch']) ? (string)$config['batch'] : null,
            'imported_at' => isset($config['imported_at']) ? (string)$config['imported_at'] : null,
            'valid_until' => isset($config['valid_until']) ? (string)$config['valid_until'] : null,
            'error' => isset($config['error']) ? (string)$config['error'] : null,
            'error_at' => isset($config['error_at']) ? (string)$config['error_at'] : null,
        ];
    }

/**
 * The definition of the current tenant's network, or null.
 *
 * @return array|null
 */
    public static function network(): ?array {
        $key = self::settings()['network'];

        return $key === '' ? null : self::networks()[$key];
    }

/**
 * Changes the network of the current tenant: the stops and departures of the
 * other one go (their codes mean nothing in this one).
 *
 * @param string $network Key of Transit.networks ('' for none).
 * @return void
 */
    public static function saveNetwork(string $network): void {
        if ($network !== '' && !isset(self::networks()[$network])) {
            return;
        }
        if ($network === self::settings()['network']) {
            return;
        }
        TableRegistry::get('Transit.TransitDepartures')->deleteAll(['id >' => 0]);
        TableRegistry::get('Transit.TransitStops')->deleteAll(['id >' => 0]);
        self::_saveConfig(['network' => $network, 'batch' => null, 'imported_at' => null, 'valid_until' => null, 'error' => null, 'error_at' => null]);
    }

/**
 * Imports the network of the current tenant.
 *
 * @return string|null Summary for the log (null: no network).
 */
    public static function run(): ?string {
        $network = self::network();
        if ($network === null) {
            return null;
        }
        try {
            $feed = new GtfsFeed(self::download($network), (int)Configure::read('Transit.maxEntryBytes'));
            $stops = self::_syncStops($feed);
            $departures = self::_writeDepartures($feed);
            self::_saveConfig(['valid_until' => $feed->validUntil(), 'error' => null, 'error_at' => null]);

            return sprintf('%d paragens, %d partidas', $stops, $departures);
        } catch (Throwable $throwable) {
            Log::write('warning', sprintf('Transit: import failed: %s', $throwable->getMessage()));
            self::_saveConfig(['error' => mb_substr($throwable->getMessage(), 0, 300), 'error_at' => gmdate('Y-m-d H:i:s')]);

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
 * Brings the stops of the tenant in line with the feed: only the stops some
 * line serves (a regional feed lists many more); new ones in (chosen at once
 * when their code is in the configuration's default_stops, as the seed of a
 * demonstration says), names, places and lines updated; one no longer in the
 * feed goes, or, if chosen, stays marked as missing.
 *
 * @param \Transit\Service\GtfsFeed $feed Feed.
 * @return int Stops kept.
 */
    private static function _syncStops(GtfsFeed $feed): int {
        $table = TableRegistry::get('Transit.TransitStops');
        $routes = $feed->routesByStop();
        $stops = array_intersect_key($feed->stops(), $routes);
        $defaults = array_fill_keys(array_map('strval', (array)(Features::config('transit')['default_stops'] ?? [])), true);
        $existing = [];
        foreach ($table->find()->toArray() as $stop) {
            $existing[(string)$stop->stop_code] = $stop;
        }
        foreach ($stops as $code => $stop) {
            $values = [
                'name' => $stop['name'],
                'latitude' => $stop['latitude'],
                'longitude' => $stop['longitude'],
                'routes' => isset($routes[$code]) ? mb_strimwidth(implode(', ', $routes[$code]), 0, 255, '…') : null,
                'missing' => 0,
            ];
            $current = $existing[(string)$code] ?? null;
            if ($current === null) {
                $table->save($values + ['stop_code' => (string)$code, 'selected' => isset($defaults[(string)$code]) ? 1 : 0]);
                continue;
            }
            $changed = (string)$current->name !== $values['name']
                || (string)$current->routes !== (string)$values['routes']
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
 * Writes the departures of the chosen stops as a new batch, makes it the one
 * the site reads and deletes the older ones.
 *
 * @param \Transit\Service\GtfsFeed $feed Feed.
 * @return int Departures written.
 */
    private static function _writeDepartures(GtfsFeed $feed): int {
        $codes = [];
        foreach (TableRegistry::get('Transit.TransitStops')->find()->andWhere(['TransitStops.selected' => 1, 'TransitStops.missing' => 0])->toArray() as $stop) {
            $codes[] = (string)$stop->stop_code;
        }
        $departures = $feed->departures($codes, BusinessDays::today(), max(1, (int)Configure::read('Transit.days')));
        $batch = bin2hex(random_bytes(8));
        $table = TableRegistry::get('Transit.TransitDepartures');
        foreach ($departures as $departure) {
            $table->save($departure + ['batch' => $batch]);
        }
        self::_saveConfig(['batch' => $batch, 'imported_at' => gmdate('Y-m-d H:i:s')]);
        $table->deleteAll(['batch !=' => $batch]);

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
 * Writes values into the feature's configuration (the rest stays).
 *
 * @param array $values Values.
 * @return void
 */
    private static function _saveConfig(array $values): void {
        Features::set('transit', Features::enabled('transit'), $values + Features::config('transit'));
    }

}
