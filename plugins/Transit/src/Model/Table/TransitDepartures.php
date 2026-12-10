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
 * Departures of the chosen stops for the next days: table transit_departures
 * (domain table, scoped by tenant), written in batches by the import
 * (Transit\Service\TransitImport); the site reads only the current batch.
 */
class TransitDepartures extends TenantScopedTable {

/**
 * The departures of a batch between two moments (UTC), by time.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options: `batch`, `from` and `until` (Y-m-d H:i:s).
 * @return \Nata\ORM\Query
 */
    public function findBetween(Query $query, array $options): Query {
        return $query
            ->where([
                'TransitDepartures.batch' => (string)$options['batch'],
                'TransitDepartures.departs_at >=' => (string)$options['from'],
                'TransitDepartures.departs_at <' => (string)$options['until'],
            ])
            ->order(['TransitDepartures.departs_at' => 'ASC', 'TransitDepartures.id' => 'ASC']);
    }

}
