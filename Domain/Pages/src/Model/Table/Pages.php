<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pages\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Pages: table pages (domain table, scoped by tenant).
 */
class Pages extends TenantScopedTable {}
