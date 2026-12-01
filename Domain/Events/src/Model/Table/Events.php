<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Events\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Events (agenda): table events (domain table, scoped by tenant).
 */
class Events extends TenantScopedTable {}
