<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Issues\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;
use Nata\ORM\Query;

/**
 * Issues: table issues (domain table, scoped by tenant).
 *
 * An issue only reaches the junta when the reporter confirms the email
 * (confirmed_at); then it is followed up in the inbox (App\Core\Inbox, type
 * 'issues'), with the common statuses.
 */
class Issues extends TenantScopedTable {

/**
 * Type of the issues in the inbox.
 *
 * @var string
 */
    public const INBOX_TYPE = 'issues';

/**
 * Confirmed issues (what the junta sees), newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findConfirmed(Query $query, array $options): Query {
        return $query
            ->where(['Issues.confirmed_at IS NOT' => null])
            ->order(['Issues.number' => 'DESC']);
    }

/**
 * Issue of a follow-up link.
 *
 * @param string $token Token of the link.
 * @return \Nata\ORM\Entity|null
 */
    public function byToken(string $token): ?Entity {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return $this->find()->where(['Issues.token_hash' => hash('sha256', $token)])->first() ?: null;
    }

}
