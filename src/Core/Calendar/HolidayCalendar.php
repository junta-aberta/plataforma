<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Calendar;

use App\Core\Cache\TenantCache;
use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;

/**
 * The holidays of the current tenant's concelho: from Calendas when it is
 * configured and the tenant has the concelho's INE code (tenants.concelho_code),
 * kept in the tenant's cache for Calendas.cacheSeconds; otherwise, or when
 * Calendas fails, the national holidays computed here plus the municipal
 * holiday of the tenant's settings (tenants.municipal_holiday). After a failure
 * Calendas is not asked again for Calendas.retryAfter seconds, so a slow or
 * missing Calendas never slows every request down.
 */
class HolidayCalendar {

/**
 * Client of Calendas.
 *
 * @var \App\Core\Calendar\CalendasClient
 */
    private CalendasClient $_client;

/**
 * Holidays already read in this request: year => dates.
 *
 * @var array<int, array<int, string>>
 */
    private array $_years = [];

/**
 * Constructor.
 *
 * @param \App\Core\Calendar\CalendasClient|null $client Client (null: the real one).
 */
    public function __construct(?CalendasClient $client = null) {
        $this->_client = $client ?? new CalendasClient();
    }

/**
 * Whether a date (Y-m-d) is a holiday of the tenant's concelho.
 *
 * @param string $date Date.
 * @return bool
 */
    public function isHoliday(string $date): bool {
        return in_array($date, $this->holidays((int)substr($date, 0, 4)), true);
    }

/**
 * Holidays of a year (Y-m-d).
 *
 * @param int $year Year.
 * @return array<int, string>
 */
    public function holidays(int $year): array {
        if (!isset($this->_years[$year])) {
            $this->_years[$year] = $this->_fromCalendas($year) ?? $this->local($year);
        }

        return $this->_years[$year];
    }

/**
 * Holidays computed here: the national ones and the tenant's municipal one.
 *
 * @param int $year Year.
 * @return array<int, string>
 */
    public function local(int $year): array {
        $dates = Holidays::national($year);
        $municipal = Holidays::municipal((string)TenantContext::current()->municipal_holiday, $year);
        if ($municipal !== null && !in_array($municipal, $dates, true)) {
            $dates[] = $municipal;
            sort($dates);
        }

        return $dates;
    }

/**
 * Holidays from Calendas (cached), or null to compute them here.
 *
 * @param int $year Year.
 * @return array<int, string>|null
 */
    private function _fromCalendas(int $year): ?array {
        $code = trim((string)TenantContext::current()->concelho_code);
        if ($code === '' || !$this->_client->isConfigured()) {
            return null;
        }
        $key = 'holidays.' . $code . '.' . $year;
        $cached = TenantCache::read($key, 'holidays');
        if (is_array($cached) && (int)($cached['until'] ?? 0) > time()) {
            return is_array($cached['dates']) ? $cached['dates'] : null;
        }

        $dates = $this->_client->holidays($code, $year);
        $seconds = $dates === null ? (int)Configure::read('Calendas.retryAfter') : (int)Configure::read('Calendas.cacheSeconds');
        TenantCache::write($key, ['until' => time() + max(60, $seconds), 'dates' => $dates], 'holidays');

        return $dates;
    }

}
