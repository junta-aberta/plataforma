<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Single-use account links (only the token hash is stored). Domain table.
 */
class AccountTokens extends TenantScopedTable {}
