<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Campaigns;

use App\Core\Auth\GlobalAuthorization;
use App\Core\Tenancy\TenantContext;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Visits that came from a campaign: a page of a freguesia asked with
 * ?utm_source=<source> (a flyer's QR code, a link in an email). The middleware
 * RecordCampaignVisit records the source and the time (nothing about the
 * visitor) and sends the visitor to the same page without the utm_*
 * parameters, so that a shared or saved address never counts again. The
 * platform administration shows them (/campanhas).
 */
final class CampaignVisits {

/**
 * What a source may be: a short slug ("flyer-v1"). Anything else is not
 * recorded (the visitor is still sent to the clean address).
 *
 * @var string
 */
    public const SOURCE_PATTERN = '/^[a-z0-9][a-z0-9._-]{0,39}$/';

/**
 * User agents of robots and link previews (WhatsApp, Facebook, …): sent to the
 * clean address, never recorded.
 *
 * @var string
 */
    public const ROBOT_PATTERN = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|curl|wget|python|http/i';

/**
 * Days of the daily counts in the report.
 *
 * @var int
 */
    public const REPORT_DAYS = 30;

/**
 * Latest visits in the report.
 *
 * @var int
 */
    public const REPORT_LATEST = 50;

/**
 * The source of a query, normalized (lower case), or null when there is none
 * or it is not a valid source.
 *
 * @param array<string, mixed> $query Query parameters.
 * @return string|null
 */
    public static function source(array $query): ?string {
        $source = $query['utm_source'] ?? null;
        if (!is_string($source)) {
            return null;
        }
        $source = strtolower(trim($source));

        return preg_match(self::SOURCE_PATTERN, $source) ? $source : null;
    }

/**
 * Whether a query has campaign parameters (utm_*).
 *
 * @param array<string, mixed> $query Query parameters.
 * @return bool
 */
    public static function hasCampaignParameters(array $query): bool {
        foreach (array_keys($query) as $name) {
            if (str_starts_with(strtolower((string)$name), 'utm_')) {
                return true;
            }
        }

        return false;
    }

/**
 * The address without the campaign parameters (the other parameters stay).
 *
 * @param string $path Path of the request.
 * @param array<string, mixed> $query Query parameters.
 * @return string
 */
    public static function cleanUrl(string $path, array $query): string {
        $kept = array_filter($query, fn ($name) => !str_starts_with(strtolower((string)$name), 'utm_'), ARRAY_FILTER_USE_KEY);
        $path = $path === '' ? '/' : $path;

        return $kept === [] ? $path : $path . '?' . http_build_query($kept);
    }

/**
 * Whether a user agent is a robot or a link preview.
 *
 * @param string $userAgent User-Agent header.
 * @return bool
 */
    public static function isRobot(string $userAgent): bool {
        return $userAgent === '' || preg_match(self::ROBOT_PATTERN, $userAgent) === 1;
    }

/**
 * Records a visit of the current tenant.
 *
 * @param string $source Valid source (source()).
 * @param int $now Time of the visit.
 * @return void
 */
    public static function record(string $source, int $now): void {
        $table = TableRegistry::get('Campaigns.CampaignVisits');
        $table->save($table->newEntity(['source' => $source, 'visited_at' => gmdate('Y-m-d H:i:s', $now)]));
    }

/**
 * What the platform administration shows, for every freguesia (one global
 * block, recorded in the audit_log): per freguesia and source, the total, the
 * last 7 and 30 days and the first and last visit; the visits per day of the
 * last REPORT_DAYS days (local dates); and the latest REPORT_LATEST visits.
 *
 * @param \App\Core\Auth\GlobalAuthorization $authorization Platform administrator.
 * @param int $now Current time.
 * @return array{sources: array<int, array{tenant_id: int, tenant: string, source: string, total: int, last7: int, last30: int, first: string, last: string}>, days: array<int, array{date: string, counts: array<string, int>, total: int}>, columns: array<int, string>, latest: array<int, array{tenant_id: int, tenant: string, source: string, visited_at: string}>}
 */
    public static function report(GlobalAuthorization $authorization, int $now): array {
        $visits = TenantContext::withoutScoping($authorization, 'Visitas por campanha', function () use ($now): array {
            return TableRegistry::get('Campaigns.CampaignVisits')->find()
                ->select(['CampaignVisits.tenant_id', 'CampaignVisits.source', 'CampaignVisits.visited_at'])
                ->order(['CampaignVisits.visited_at' => 'DESC'])
                ->hydrate(false)
                ->toArray();
        });
        $names = [];
        foreach (TableRegistry::get('Tenancy.Tenants')->find()->select(['Tenants.id', 'Tenants.name'])->hydrate(false)->toArray() as $row) {
            $names[(int)$row['id']] = (string)$row['name'];
        }
        $timezone = new DateTimeZone((string)Configure::read('Config.displayTimezone'));
        $today = (new DateTimeImmutable('@' . $now))->setTimezone($timezone)->setTime(0, 0);
        $firstDay = $today->modify('-' . (self::REPORT_DAYS - 1) . ' days')->format('Y-m-d');

        $sources = [];
        $days = [];
        $latest = [];
        foreach ($visits as $visit) {
            $tenantId = (int)$visit['tenant_id'];
            $source = (string)$visit['source'];
            $visitedAt = $visit['visited_at'] instanceof DateTimeInterface ? $visit['visited_at']->format('Y-m-d H:i:s') : (string)$visit['visited_at'];
            $time = strtotime($visitedAt . ' UTC');
            $key = $tenantId . '|' . $source;
            if (!isset($sources[$key])) {
                $sources[$key] = ['tenant_id' => $tenantId, 'tenant' => $names[$tenantId] ?? ('#' . $tenantId), 'source' => $source, 'total' => 0, 'last7' => 0, 'last30' => 0, 'first' => $visitedAt, 'last' => $visitedAt];
            }
            $sources[$key]['total']++;
            $sources[$key]['last7'] += $time > $now - 7 * 86400 ? 1 : 0;
            $sources[$key]['last30'] += $time > $now - 30 * 86400 ? 1 : 0;
            $sources[$key]['first'] = $visitedAt;
            $date = (new DateTimeImmutable('@' . $time))->setTimezone($timezone)->format('Y-m-d');
            if ($date >= $firstDay) {
                $column = $sources[$key]['tenant'] . ' · ' . $source;
                $days[$date][$column] = ($days[$date][$column] ?? 0) + 1;
            }
            if (count($latest) < self::REPORT_LATEST) {
                $latest[] = ['tenant_id' => $tenantId, 'tenant' => $sources[$key]['tenant'], 'source' => $source, 'visited_at' => $visitedAt];
            }
        }

        // Only the sources with visits in the days of the table, newest first.
        $columns = [];
        foreach ($sources as $row) {
            $column = $row['tenant'] . ' · ' . $row['source'];
            foreach ($days as $counts) {
                if (isset($counts[$column])) {
                    $columns[] = $column;
                    break;
                }
            }
        }
        $dayRows = [];
        krsort($days);
        foreach ($days as $date => $counts) {
            $dayRows[] = ['date' => (string)$date, 'counts' => $counts, 'total' => array_sum($counts)];
        }
        usort($sources, fn (array $a, array $b) => strcmp($b['last'], $a['last']));

        return ['sources' => array_values($sources), 'days' => $dayRows, 'columns' => array_values(array_unique($columns)), 'latest' => $latest];
    }

}
