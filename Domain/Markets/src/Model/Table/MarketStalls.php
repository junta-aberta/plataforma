<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Stalls of the markets: table market_stalls (domain table, scoped by tenant).
 */
class MarketStalls extends TenantScopedTable {

/**
 * Stalls of a market, by code (natural order: A2 before A10).
 *
 * @param int $marketId Market.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function ofMarket(int $marketId): array {
        $stalls = $this->find()->where(['MarketStalls.market_id' => $marketId])->toArray();
        usort($stalls, fn ($first, $second) => strnatcasecmp((string)$first->code, (string)$second->code));

        return $stalls;
    }

/**
 * Stalls of a market: id => code.
 *
 * @param int $marketId Market.
 * @return array<int, string>
 */
    public function codes(int $marketId): array {
        $codes = [];
        foreach ($this->ofMarket($marketId) as $stall) {
            $codes[(int)$stall->id] = (string)$stall->code;
        }

        return $codes;
    }

}
