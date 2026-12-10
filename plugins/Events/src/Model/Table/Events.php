<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Events\Model\Table;

use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Query;

/**
 * Events (agenda): table events (domain table, scoped by tenant).
 */
class Events extends TenantScopedTable {

/**
 * The photos of a event (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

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

/**
 * Events on some day of a period (they start before its end and have not
 * ended before its start; one without an end lasts until its start), by start.
 * Past ones too: a month of the calendar shows what happened in it.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options `from` and `until` (UTC, Y-m-d H:i:s; until is exclusive).
 * @return \Nata\ORM\Query
 */
    public function findInPeriod(Query $query, array $options): Query {
        return $query
            ->where([
                'Events.starts_at <' => (string)$options['until'],
                'OR' => [
                    'Events.ends_at >=' => (string)$options['from'],
                    'AND' => ['Events.ends_at IS' => null, 'Events.starts_at >=' => (string)$options['from']],
                ],
            ])
            ->order(['Events.starts_at' => 'ASC', 'Events.id' => 'ASC']);
    }

}
