<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;
use Nata\ORM\Query;

/**
 * Online requests of the services: table service_requests (domain table,
 * scoped by tenant). A request without an account reaches the junta only when
 * the email is confirmed (confirmed_at); then it is followed up in the inbox
 * (App\Core\Inbox, type 'services').
 */
class ServiceRequests extends TenantScopedTable {

/**
 * Type of the requests in the inbox.
 *
 * @var string
 */
    public const INBOX_TYPE = 'services';

/**
 * Data that can be asked of a witness: key => label (pt-PT). The name is
 * always asked.
 *
 * @var array<string, string>
 */
    public const WITNESS_FIELDS = [
        'name' => 'Nome completo',
        'id_number' => 'N.º do documento de identificação',
        'tax_number' => 'NIF',
        'address' => 'Morada',
        'phone' => 'Telefone',
    ];

/**
 * Requests that reached the junta (confirmed), newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findConfirmed(Query $query, array $options): Query {
        return $query
            ->where(['ServiceRequests.confirmed_at IS NOT' => null])
            ->order(['ServiceRequests.number' => 'DESC']);
    }

/**
 * Requests of a fregues account, newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`user_id`).
 * @return \Nata\ORM\Query
 */
    public function findOfUser(Query $query, array $options): Query {
        return $query
            ->where(['ServiceRequests.user_id' => (int)$options['user_id']])
            ->order(['ServiceRequests.number' => 'DESC']);
    }

/**
 * Request of a follow-up link.
 *
 * @param string $token Token of the link.
 * @return \Nata\ORM\Entity|null
 */
    public function byToken(string $token): ?Entity {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return $this->find()->where(['ServiceRequests.token_hash' => hash('sha256', $token)])->first() ?: null;
    }

}
