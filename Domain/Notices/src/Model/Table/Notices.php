<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Notices\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Query;

/**
 * Notices: table notices (domain table, scoped by tenant).
 *
 * General notices of the junta (water cuts, closed roads...), never editais. A
 * notice is visible between starts_at and ends_at (UTC; either may be empty).
 */
class Notices extends TenantScopedTable {

/**
 * Notices in force, urgent first, then the newest.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`now`: DateTimeInterface, for tests).
 * @return \Nata\ORM\Query
 */
    public function findCurrent(Query $query, array $options): Query {
        $now = ($options['now'] ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

        return $query
            ->where([
                'OR' => ['Notices.starts_at IS' => null, 'Notices.starts_at <=' => $now],
            ])
            ->andWhere([
                'OR' => ['Notices.ends_at IS' => null, 'Notices.ends_at >=' => $now],
            ])
            ->order(['Notices.urgent' => 'DESC', 'Notices.starts_at' => 'DESC', 'Notices.id' => 'DESC']);
    }

/**
 * Notices in force whose occurrence has not ended yet (a water cut today or
 * later), by the start of the occurrence. Use after find('current').
 *
 * @param \Nata\ORM\Query $query Query (of find('current')).
 * @param array $options Options (`now`: DateTimeInterface, for tests).
 * @return \Nata\ORM\Query
 */
    public function findHappening(Query $query, array $options): Query {
        $now = ($options['now'] ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

        return $query
            ->andWhere(['Notices.occurs_from IS NOT' => null])
            ->andWhere([
                'OR' => [
                    'Notices.occurs_until >=' => $now,
                    'AND' => ['Notices.occurs_until IS' => null, 'Notices.occurs_from >=' => $now],
                ],
            ])
            ->order(['Notices.occurs_from' => 'ASC', 'Notices.id' => 'ASC']);
    }

}
