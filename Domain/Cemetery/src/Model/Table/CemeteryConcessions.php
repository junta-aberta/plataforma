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
 * Concessions of the plots: table cemetery_concessions (domain table, scoped
 * by tenant). A plot keeps every concession it had.
 */
class CemeteryConcessions extends TenantScopedTable {

/**
 * Kinds: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const KINDS = [
        'perpetual' => 'Perpétua',
        'temporary' => 'Temporária',
    ];

/**
 * Concessions of a plot, newest first.
 *
 * @param int $plotId Plot.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function ofPlot(int $plotId): array {
        return $this->find()
            ->where(['CemeteryConcessions.plot_id' => $plotId])
            ->order(['CemeteryConcessions.starts_on' => 'DESC', 'CemeteryConcessions.id' => 'DESC'])
            ->toArray();
    }

/**
 * Temporary concessions ending between two dates (the junta has to warn the
 * holder and decide on renewal or exhumation), soonest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options `from` and `until` (Y-m-d).
 * @return \Nata\ORM\Query
 */
    public function findEnding(Query $query, array $options): Query {
        return $query
            ->where([
                'CemeteryConcessions.kind' => 'temporary',
                'CemeteryConcessions.ends_on >=' => (string)$options['from'],
                'CemeteryConcessions.ends_on <=' => (string)$options['until'],
            ])
            ->order(['CemeteryConcessions.ends_on' => 'ASC']);
    }

}
