<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Notices\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Notices: table notices (domain table, scoped by tenant).
 */
class Notices extends TenantScopedTable {}
