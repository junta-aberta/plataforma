<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Events\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Query;

/**
 * Events (agenda): table events (domain table, scoped by tenant).
 */
class Events extends TenantScopedTable {

/**
 * Events that have not ended yet (an event without an end lasts until its
 * start), soonest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`now`: DateTimeInterface, for tests).
 * @return \Nata\ORM\Query
 */
    public function findUpcoming(Query $query, array $options): Query {
        $now = ($options['now'] ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

        return $query
            ->where([
                'OR' => [
                    'Events.ends_at >=' => $now,
                    'AND' => ['Events.ends_at IS' => null, 'Events.starts_at >=' => $now],
                ],
            ])
            ->order(['Events.starts_at' => 'ASC', 'Events.id' => 'ASC']);
    }

}
