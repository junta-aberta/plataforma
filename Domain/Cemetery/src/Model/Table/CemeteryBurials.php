<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * People buried in the plots: table cemetery_burials (domain table, scoped by
 * tenant), with the exhumation or transfer that took the remains out.
 */
class CemeteryBurials extends TenantScopedTable {

/**
 * What took the remains out of the plot: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const REMOVALS = [
        'exhumation' => 'Exumação',
        'transfer' => 'Trasladação',
    ];

/**
 * Burials of a plot, newest first.
 *
 * @param int $plotId Plot.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function ofPlot(int $plotId): array {
        return $this->find()
            ->where(['CemeteryBurials.plot_id' => $plotId])
            ->order(['CemeteryBurials.buried_on' => 'DESC', 'CemeteryBurials.id' => 'DESC'])
            ->toArray();
    }

/**
 * People still buried in some plots (the public search): not exhumed nor
 * transferred, by name.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options `plot_ids`: the plots of the cemeteries that allow the search.
 * @return \Nata\ORM\Query
 */
    public function findStillBuried(Query $query, array $options): Query {
        return $query
            ->where([
                'CemeteryBurials.plot_id IN' => (array)$options['plot_ids'] ?: [0],
                'CemeteryBurials.removed_on IS' => null,
            ])
            ->order(['CemeteryBurials.deceased_name' => 'ASC']);
    }

}
