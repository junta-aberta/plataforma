<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Requests\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;
use Nata\ORM\Query;

/**
 * Messages of the contact form: table contact_requests (domain table, scoped
 * by tenant). A message reaches the junta when the sender confirms the email
 * (confirmed_at); then it is followed up in the inbox (App\Core\Inbox, type
 * 'requests').
 */
class ContactRequests extends TenantScopedTable {

/**
 * Type of the messages in the inbox.
 *
 * @var string
 */
    public const INBOX_TYPE = 'requests';

/**
 * Confirmed messages (what the junta sees), newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findConfirmed(Query $query, array $options): Query {
        return $query
            ->where(['ContactRequests.confirmed_at IS NOT' => null])
            ->order(['ContactRequests.number' => 'DESC']);
    }

/**
 * Message of a follow-up link.
 *
 * @param string $token Token of the link.
 * @return \Nata\ORM\Entity|null
 */
    public function byToken(string $token): ?Entity {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return $this->find()->where(['ContactRequests.token_hash' => hash('sha256', $token)])->first() ?: null;
    }

}
