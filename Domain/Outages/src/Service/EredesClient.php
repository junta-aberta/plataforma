<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Outages\Service;

use Nata\Core\Configure;

/**
 * Client of the open data of E-REDES (e-redes.opendatasoft.com, licence
 * CC BY 4.0): the dataset "Scheduled Maintenance Activities on the
 * Distribution Network" (network-scheduling-work), one record per postcode
 * of each planned interruption: zipcode, municipality, parish,
 * startdatetime, enddatetime (local time, no zone), durationallocation
 * (minutes), interrupcao_programada.
 *
 * The API is asked by concelho only: its exact match on the parish fails on
 * names with brackets ("União das freguesias de Braga (Maximinos, Sé e
 * Cividade)"), so the parish is compared by EredesImport. Every method
 * returns null when E-REDES does not answer in Outages.eredes.timeout seconds
 * or answers something else.
 */
class EredesClient {

/**
 * Every planned interruption of a concelho, as published now.
 *
 * @param string $municipality Concelho, as E-REDES writes it ("Guimarães").
 * @return array<int, array>|null Records, or null on failure.
 */
    public function records(string $municipality): ?array {
        $pageSize = max(1, min(100, (int)Configure::read('Outages.eredes.pageSize')));
        $maxRecords = max($pageSize, (int)Configure::read('Outages.eredes.maxRecords'));
        $records = [];
        for ($offset = 0; $offset < $maxRecords; $offset += $pageSize) {
            $page = $this->_json('/records', [
                'where' => sprintf('municipality="%s"', self::quote($municipality)),
                'order_by' => 'startdatetime',
                'limit' => $pageSize,
                'offset' => $offset,
            ]);
            if ($page === null || !isset($page['results']) || !is_array($page['results'])) {
                return null;
            }
            $records = array_merge($records, array_values(array_filter($page['results'], 'is_array')));
            if (count($page['results']) < $pageSize || count($records) >= (int)($page['total_count'] ?? 0)) {
                break;
            }
        }

        return $records;
    }

/**
 * Names of the parishes of a concelho with planned interruptions now (only
 * those: a parish without any is not in the dataset).
 *
 * @param string $municipality Concelho.
 * @return array<int, string>|null Names, sorted, or null on failure.
 */
    public function parishes(string $municipality): ?array {
        $data = $this->_json('/records', [
            'where' => sprintf('municipality="%s"', self::quote($municipality)),
            'group_by' => 'parish',
            'limit' => 100,
        ]);
        if ($data === null || !isset($data['results']) || !is_array($data['results'])) {
            return null;
        }
        $names = [];
        foreach ($data['results'] as $row) {
            $name = trim((string)($row['parish'] ?? ''));
            if ($name !== '') {
                $names[] = $name;
            }
        }
        sort($names);

        return $names;
    }

/**
 * A value inside the double quotes of an ODSQL string.
 *
 * @param string $value Value.
 * @return string
 */
    public static function quote(string $value): string {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
    }

/**
 * Body of a path of the dataset, decoded.
 *
 * @param string $path Path after the base URL.
 * @param array<string, scalar> $query Query string.
 * @return array|null
 */
    private function _json(string $path, array $query): ?array {
        $url = rtrim((string)Configure::read('Outages.eredes.baseUrl'), '/') . $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $body = $this->fetch($url, max(1, (int)Configure::read('Outages.eredes.timeout')));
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
