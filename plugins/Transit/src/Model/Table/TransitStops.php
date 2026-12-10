<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Transit\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Stops of the networks of the freguesia: table transit_stops (domain table,
 * scoped by tenant), written by the import (Transit\Service\TransitImport);
 * the junta chooses the ones shown on the site (selected).
 */
class TransitStops extends TenantScopedTable {

/**
 * The chosen stops, by name.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findSelected(Query $query, array $options): Query {
        return $query
            ->where(['TransitStops.selected' => 1])
            ->order(['TransitStops.name' => 'ASC', 'TransitStops.stop_code' => 'ASC']);
    }

}
