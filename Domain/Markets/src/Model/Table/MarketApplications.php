<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;
use Nata\ORM\Query;

/**
 * Vendors' applications to the markets: table market_applications (domain
 * table, scoped by tenant). One reaches the junta when the email is confirmed
 * (confirmed_at); then it is followed up in the inbox (type 'markets').
 */
class MarketApplications extends TenantScopedTable {

/**
 * Type of the applications in the inbox.
 *
 * @var string
 */
    public const INBOX_TYPE = 'markets';

/**
 * Confirmed applications, newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options `market_id` (optional).
 * @return \Nata\ORM\Query
 */
    public function findConfirmed(Query $query, array $options): Query {
        $query->where(['MarketApplications.confirmed_at IS NOT' => null]);
        if (isset($options['market_id'])) {
            $query->andWhere(['MarketApplications.market_id' => (int)$options['market_id']]);
        }

        return $query->order(['MarketApplications.number' => 'DESC']);
    }

/**
 * Application of a follow-up link.
 *
 * @param string $token Token of the link.
 * @return \Nata\ORM\Entity|null
 */
    public function byToken(string $token): ?Entity {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return $this->find()->where(['MarketApplications.token_hash' => hash('sha256', $token)])->first() ?: null;
    }

}
