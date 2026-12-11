<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Weather\Service;

use Nata\Core\Configure;

/**
 * Client of the open data of IPMA (Instituto Português do Mar e da Atmosfera,
 * api.ipma.pt/open-data): the forecast locations, the daily forecast of a
 * location, the weather warnings in force and the rural fire danger of each
 * concelho. Each method returns the decoded JSON, or null when IPMA does not
 * answer in Weather.timeout seconds or answers something else.
 */
class IpmaClient {

/**
 * Forecast locations (district capitals and islands): data[] with
 * globalIdLocal, idDistrito, idAreaAviso and local.
 *
 * @return array|null
 */
    public function locations(): ?array {
        return $this->_json('/distrits-islands.json');
    }

/**
 * The last hours of observation of the surface stations (GeoJSON): features
 * with the station's coordinates and properties idEstacao, localEstacao,
 * time (UTC) and temperatura (-99 when the station did not measure it).
 *
 * @return array|null
 */
    public function observations(): ?array {
        return $this->_json('/observation/meteorology/stations/obs-surface.geojson');
    }

/**
 * Daily forecast of a location (5 days): data[] with forecastDate, tMin,
 * tMax, idWeatherType, precipitaProb, predWindDir, classWindSpeed.
 *
 * @param int $globalIdLocal Location.
 * @return array|null
 */
    public function forecast(int $globalIdLocal): ?array {
        return $this->_json('/forecast/meteorology/cities/daily/' . $globalIdLocal . '.json');
    }

/**
 * Weather warnings of the next days, for every area: a list of
 * idAreaAviso, awarenessTypeName, awarenessLevelID, startTime, endTime, text.
 *
 * @return array|null
 */
    public function warnings(): ?array {
        return $this->_json('/forecast/warnings/warnings_www.json');
    }

/**
 * Rural fire danger of today (day 0) or tomorrow (day 1) for every concelho:
 * dataPrev and local[DICO].data.rcm (1 to 5).
 *
 * @param int $day 0 or 1.
 * @return array|null
 */
    public function fireDanger(int $day = 0): ?array {
        return $this->_json('/forecast/meteorology/rcm/rcm-d' . max(0, min(1, $day)) . '.json');
    }

/**
 * Body of a path of the open data, decoded.
 *
 * @param string $path Path after the base URL.
 * @return array|null
 */
    private function _json(string $path): ?array {
        $body = $this->fetch(rtrim((string)Configure::read('Weather.baseUrl'), '/') . $path, max(1, (int)Configure::read('Weather.timeout')));
        if ($body === null) {
            return null;
        }
        $data = json_decode($body, true);

        return is_array($data) ? $data : null;
    }

/**
 * GET of a URL (overridden in the tests).
 *
 * @param string $url URL.
 * @param int $timeout Seconds.
 * @return string|null Body of a 2xx answer, or null.
 */
    protected function fetch(string $url, int $timeout): ?string {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'JuntaAberta',
        ]);
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        return is_string($body) && $status >= 200 && $status < 300 ? $body : null;
    }

}
