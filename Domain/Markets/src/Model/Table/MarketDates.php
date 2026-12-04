<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Days of the markets: table market_dates (domain table, scoped by tenant).
 */
class MarketDates extends TenantScopedTable {

/**
 * Dates that have not ended yet, soonest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options `market_ids` (optional): only these markets.
 * @return \Nata\ORM\Query
 */
    public function findUpcoming(Query $query, array $options): Query {
        $now = gmdate('Y-m-d H:i:s');
        $query->where(['OR' => [
            ['MarketDates.ends_at >=' => $now],
            ['MarketDates.ends_at IS' => null, 'MarketDates.starts_at >=' => gmdate('Y-m-d 00:00:00')],
        ]]);
        if (isset($options['market_ids'])) {
            $query->andWhere(['MarketDates.market_id IN' => (array)$options['market_ids'] ?: [0]]);
        }

        return $query->order(['MarketDates.starts_at' => 'ASC']);
    }

/**
 * Dates of a market, newest first.
 *
 * @param int $marketId Market.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function ofMarket(int $marketId): array {
        return $this->find()
            ->where(['MarketDates.market_id' => $marketId])
            ->order(['MarketDates.starts_at' => 'DESC'])
            ->toArray();
    }

}
