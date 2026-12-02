<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * The catalog of the junta's services: table services (domain table, scoped by
 * tenant). Everything about a service is configuration made in the management
 * area: no service has code of its own.
 */
class Services extends TenantScopedTable {

/**
 * Only at the counter.
 *
 * @var string
 */
    public const MODE_IN_PERSON = 'in_person';

/**
 * Only online.
 *
 * @var string
 */
    public const MODE_ONLINE = 'online';

/**
 * Online or at the counter.
 *
 * @var string
 */
    public const MODE_BOTH = 'both';

/**
 * How a service is requested: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const REQUEST_MODES = [
        self::MODE_IN_PERSON => 'Só presencialmente',
        self::MODE_ONLINE => 'Só online',
        self::MODE_BOTH => 'Online ou presencialmente',
    ];

/**
 * No identity check: a confirmed email is enough (no account).
 *
 * @var string
 */
    public const IDENTITY_NONE = 'none';

/**
 * Fregues account, and the identity checked in person at the counter.
 *
 * @var string
 */
    public const IDENTITY_IN_PERSON = 'in_person';

/**
 * Strong authentication (Chave Móvel Digital): reserved, not implemented, so
 * never offered in the management area.
 *
 * @var string
 */
    public const IDENTITY_STRONG = 'strong';

/**
 * Identity checks the management area offers: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const IDENTITY_CHECKS = [
        self::IDENTITY_IN_PERSON => 'Conta de freguês e identificação presencial (documento de identificação ao balcão)',
        self::IDENTITY_NONE => 'Nenhuma: basta um email confirmado, sem conta',
    ];

/**
 * Dealt with on the platform.
 *
 * @var string
 */
    public const HANDLED_PLATFORM = 'platform';

/**
 * Dealt with in another system, followed on the platform until done.
 *
 * @var string
 */
    public const HANDLED_EXTERNAL = 'external';

/**
 * Where a service is dealt with: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const HANDLED_IN = [
        self::HANDLED_PLATFORM => 'Na plataforma',
        self::HANDLED_EXTERNAL => 'Noutro sistema (acompanhado aqui até ficar concluído)',
    ];

/**
 * Slugs that are paths of the module (/servicos/pedidos, ...), never given to
 * a service.
 *
 * @var array<int, string>
 */
    public const RESERVED_SLUGS = ['pedidos', 'enviado', 'acompanhar', 'verificar'];

/**
 * Published services, by title (the public catalog).
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['Services.published' => 1])
            ->order(['Services.title' => 'ASC']);
    }

}
