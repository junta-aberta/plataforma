<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Avisos\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Avisos: tabela avisos (de domínio, com scoping por freguesia).
 */
class Avisos extends TenantScopedTable {}
