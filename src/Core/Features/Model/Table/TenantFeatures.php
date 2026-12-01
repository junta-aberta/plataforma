<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Features\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Features (modules) enabled per freguesia, each with its own JSON configuration.
 *
 * Domain table: each freguesia only sees its own rows.
 */
class TenantFeatures extends TenantScopedTable {}
