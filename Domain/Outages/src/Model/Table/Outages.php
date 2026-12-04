<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Outages\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Planned outages of electricity, water and others: table outages (domain
 * table, scoped by tenant).
 */
class Outages extends TenantScopedTable {

/**
 * What is cut: stored value => label (pt-PT). The same for every junta.
 *
 * @var array<string, string>
 */
    public const KINDS = [
        'electricity' => 'Corte de eletricidade',
        'water' => 'Corte de água',
        'gas' => 'Corte de gás',
        'road' => 'Corte de estrada',
        'other' => 'Outro corte',
    ];

/**
 * The published outages not over yet (an outage without an end is over at
 * the end of its day), the soonest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findCurrent(Query $query, array $options): Query {
        $now = gmdate('Y-m-d H:i:s');

        return $query
            ->where([
                'Outages.published' => 1,
                'OR' => [
                    ['Outages.ends_at >=' => $now],
                    ['Outages.ends_at IS' => null, 'Outages.starts_at >=' => gmdate('Y-m-d H:i:s', time() - 86400)],
                ],
            ])
            ->order(['Outages.starts_at' => 'ASC']);
    }

}
