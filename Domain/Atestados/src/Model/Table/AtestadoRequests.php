<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Atestados\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;
use Nata\ORM\Query;

/**
 * Atestado requests: table atestado_requests (domain table, scoped by tenant).
 */
class AtestadoRequests extends TenantScopedTable {

/**
 * Waiting for the junta.
 *
 * @var string
 */
    public const SUBMITTED = 'submitted';

/**
 * Issued (numbered PDF).
 *
 * @var string
 */
    public const ISSUED = 'issued';

/**
 * Refused, with a reason.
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
        self::SUBMITTED => 'Em análise',
        self::ISSUED => 'Emitido',
        self::REJECTED => 'Recusado',
    ];

/**
 * File category of the issued PDFs (FilePolicy in the module's bootstrap).
 *
 * @var string
 */
    public const FILE_CATEGORY = 'atestados';

/**
 * Requests of a user, newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`user_id`: required).
 * @return \Nata\ORM\Query
 */
    public function findOfUser(Query $query, array $options): Query {
        return $query
            ->where(['AtestadoRequests.user_id' => (int)$options['user_id']])
            ->order(['AtestadoRequests.id' => 'DESC']);
    }

/**
 * Requests with a status (management lists): waiting ones oldest first, the
 * others newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`status`).
 * @return \Nata\ORM\Query
 */
    public function findWithStatus(Query $query, array $options): Query {
        $status = (string)$options['status'];

        return $query
            ->where(['AtestadoRequests.status' => $status])
            ->order(['AtestadoRequests.id' => $status === self::SUBMITTED ? 'ASC' : 'DESC']);
    }

/**
 * Issued atestado with a verification code ("ABCD-EFGH-JKLM", any case, with or without dashes).
 *
 * @param string $code Code as typed.
 * @return \Nata\ORM\Entity|null
 */
    public function byVerificationCode(string $code): ?Entity {
        $code = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $code));
        if (!preg_match('/^[A-Z0-9]{12}$/', $code)) {
            return null;
        }

        return $this->find()->where([
            'AtestadoRequests.verification_code' => $code,
            'AtestadoRequests.status' => self::ISSUED,
        ])->first() ?: null;
    }

}
