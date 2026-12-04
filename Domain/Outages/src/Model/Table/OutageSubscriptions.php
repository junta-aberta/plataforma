<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Outages\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;

/**
 * Email subscriptions to the outage notices: table outage_subscriptions
 * (domain table, scoped by tenant).
 */
class OutageSubscriptions extends TenantScopedTable {

/**
 * The subscription with the token of a link, or null.
 *
 * @param string $token Token.
 * @return \Nata\ORM\Entity|null
 */
    public function byToken(string $token): ?Entity {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return $this->find()->where(['OutageSubscriptions.token_hash' => hash('sha256', $token)])->first() ?: null;
    }

}
