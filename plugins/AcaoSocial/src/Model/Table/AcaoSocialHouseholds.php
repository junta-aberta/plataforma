<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace AcaoSocial\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * The processes of the acao social, one per household: table
 * acao_social_households (domain table, scoped by tenant).
 */
class AcaoSocialHouseholds extends TenantScopedTable {

/**
 * Open process.
 *
 * @var string
 */
    public const OPEN = 'open';

/**
 * Closed process.
 *
 * @var string
 */
    public const CLOSED = 'closed';

/**
 * The states as the management writes them.
 *
 * @var array<string, string>
 */
    public const STATUSES = [self::OPEN => 'Em acompanhamento', self::CLOSED => 'Encerrado'];

}
