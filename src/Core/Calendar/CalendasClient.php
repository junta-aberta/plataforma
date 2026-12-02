<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Calendar;

use Nata\Core\Configure;
use Throwable;

/**
 * Client of the Calendas API (GET /v1/holidays): the holidays of a concelho in
 * a year. It never throws and never waits longer than Calendas.timeout: any
 * failure (no key, network, HTTP error, unexpected JSON) gives null, and the
 * caller computes the holidays itself.
 */
class CalendasClient {

/**
 * Scopes of Calendas that are days off (the optional ones, e.g. Carnival, are not).
 *
 * @var array<int, string>
 */
    public const COUNTED_SCOPES = ['national', 'regional', 'municipal'];

/**
 * Whether a key is configured.
 *
 * @return bool
 */
    public function isConfigured(): bool {
        return (string)Configure::read('Calendas.apiKey') !== '';
    }

/**
 * Holidays of a concelho in a year, as Y-m-d (sorted, without repeats), or
 * null when Calendas is not configured or did not answer.
 *
 * @param string $municipality INE code of the concelho (or its Calendas slug).
 * @param int $year Year.
 * @return array<int, string>|null
 */
    public function holidays(string $municipality, int $year): ?array {
        if (!$this->isConfigured() || trim($municipality) === '') {
            return null;
        }
        $url = (string)Configure::read('Calendas.baseUrl') . '/v1/holidays?' . http_build_query(['year' => $year, 'municipality' => trim($municipality)]);
        try {
            $body = $this->fetch($url, (string)Configure::read('Calendas.apiKey'), max(1, (int)Configure::read('Calendas.timeout')));
        } catch (Throwable $exception) {
            return null;
        }

        return $body === null ? null : self::parse($body, $year);
    }

/**
 * Dates of the holidays that are days off, from the JSON of /v1/holidays;
 * null when the JSON is not the expected one.
 *
 * @param string $body JSON.
 * @param int $year Year asked.
 * @return array<int, string>|null
 */
    public static function parse(string $body, int $year): ?array {
        $json = json_decode($body, true);
        if (!is_array($json) || !isset($json['data']['holidays']) || !is_array($json['data']['holidays'])) {
            return null;
        }
        $dates = [];
        foreach ($json['data']['holidays'] as $holiday) {
            $date = is_array($holiday) ? (string)($holiday['date'] ?? '') : '';
            if (!preg_match('/^' . $year . '-\d{2}-\d{2}$/', $date) || !in_array($holiday['scope'] ?? '', self::COUNTED_SCOPES, true)) {
                continue;
            }
            $dates[$date] = true;
        }
        $dates = array_keys($dates);
        sort($dates);

        return $dates;
    }

/**
 * Body of a successful GET (2xx), or null.
 *
 * @param string $url URL.
 * @param string $apiKey Key (X-Api-Key header, never in the URL).
 * @param int $timeout Seconds.
 * @return string|null
 */
    protected function fetch(string $url, string $apiKey, int $timeout): ?string {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-Api-Key: ' . $apiKey],
            CURLOPT_USERAGENT => 'JuntaAberta',
        ]);
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        return is_string($body) && $status >= 200 && $status < 300 ? $body : null;
    }

}
