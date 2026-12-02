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
 * An issue starts 'unconfirmed' and only reaches the junta when the reporter
 * confirms the email (status 'open').
 */
class Issues extends TenantScopedTable {

/**
 * Not confirmed by the reporter yet (invisible to the junta).
 *
 * @var string
 */
    public const UNCONFIRMED = 'unconfirmed';

/**
 * Confirmed, waiting for the junta.
 *
 * @var string
 */
    public const OPEN = 'open';

/**
 * Being solved.
 *
 * @var string
 */
    public const IN_PROGRESS = 'in_progress';

/**
 * Solved.
 *
 * @var string
 */
    public const RESOLVED = 'resolved';

/**
 * Not accepted (not the junta's, duplicate, not a problem).
 *
 * @var string
 */
    public const REJECTED = 'rejected';

/**
 * Status => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const STATUS_LABELS = [
        self::UNCONFIRMED => 'Por confirmar',
        self::OPEN => 'Recebida',
        self::IN_PROGRESS => 'Em resolução',
        self::RESOLVED => 'Resolvida',
        self::REJECTED => 'Não aceite',
    ];

/**
 * Statuses the junta can set.
 *
 * @var array<int, string>
 */
    public const MANAGED_STATUSES = [self::OPEN, self::IN_PROGRESS, self::RESOLVED, self::REJECTED];

/**
 * Confirmed issues (what the junta sees), newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`status`: one status or a list).
 * @return \Nata\ORM\Query
 */
    public function findConfirmed(Query $query, array $options): Query {
        $statuses = isset($options['status']) ? (array)$options['status'] : self::MANAGED_STATUSES;
        $statuses = array_values(array_intersect($statuses, self::MANAGED_STATUSES)) ?: self::MANAGED_STATUSES;

        return $query
            ->where(['Issues.status IN' => $statuses])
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
