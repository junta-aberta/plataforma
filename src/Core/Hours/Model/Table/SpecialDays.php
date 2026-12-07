<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Hours\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * The special days of the opening hours (App\Core\Hours\OpeningHours): table
 * special_days (domain table, scoped by tenant). One row per schedule and
 * date, its hours replacing the week's ([] = closed all day).
 */
class SpecialDays extends TenantScopedTable {
}
