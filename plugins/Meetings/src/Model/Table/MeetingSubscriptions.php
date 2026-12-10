<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Meetings\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;

/**
 * Email subscriptions to the notices of the meetings: table
 * meeting_subscriptions (domain table, scoped by tenant).
 */
class MeetingSubscriptions extends TenantScopedTable {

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

        return $this->find()->where(['MeetingSubscriptions.token_hash' => hash('sha256', $token)])->first() ?: null;
    }

/**
 * The confirmed subscriptions that follow an orgao.
 *
 * @param string $orgao Orgao (Meetings::ORGAOS key).
 * @return array<int, \Nata\ORM\Entity>
 */
    public function following(string $orgao): array {
        $subscriptions = $this->find()->where(['MeetingSubscriptions.confirmed_at IS NOT' => null])->order(['MeetingSubscriptions.id' => 'ASC'])->toArray();

        return array_values(array_filter($subscriptions, fn (Entity $subscription) => in_array($orgao, $subscription->orgaoList(), true)));
    }

}
