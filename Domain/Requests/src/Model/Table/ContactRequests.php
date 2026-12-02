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
 * by tenant). A message starts 'unconfirmed' and reaches the junta when the
 * sender confirms the email ('open').
 */
class ContactRequests extends TenantScopedTable {

/**
 * Not confirmed by the sender yet (invisible to the junta).
 *
 * @var string
 */
    public const UNCONFIRMED = 'unconfirmed';

/**
 * Waiting for an answer.
 *
 * @var string
 */
    public const OPEN = 'open';

/**
 * Answered.
 *
 * @var string
 */
    public const ANSWERED = 'answered';

/**
 * Closed without an answer (spam, duplicate, nothing to answer).
 *
 * @var string
 */
    public const CLOSED = 'closed';

/**
 * Status => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const STATUS_LABELS = [
        self::UNCONFIRMED => 'Por confirmar',
        self::OPEN => 'Por responder',
        self::ANSWERED => 'Respondido',
        self::CLOSED => 'Fechado',
    ];

/**
 * Statuses the junta can set.
 *
 * @var array<int, string>
 */
    public const MANAGED_STATUSES = [self::OPEN, self::ANSWERED, self::CLOSED];

/**
 * Confirmed messages (what the junta sees), newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`status`: one status or a list).
 * @return \Nata\ORM\Query
 */
    public function findConfirmed(Query $query, array $options): Query {
        $statuses = isset($options['status']) ? (array)$options['status'] : self::MANAGED_STATUSES;
        $statuses = array_values(array_intersect($statuses, self::MANAGED_STATUSES)) ?: self::MANAGED_STATUSES;

        return $query
            ->where(['ContactRequests.status IN' => $statuses])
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
