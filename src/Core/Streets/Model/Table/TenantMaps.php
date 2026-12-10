<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Map of the freguesia (table tenant_maps, one row per tenant): the boundary
 * from OpenStreetMap and the extract of the map tiles (App\Core\Streets\StreetMap).
 */
class TenantMaps extends TenantScopedTable {

}
