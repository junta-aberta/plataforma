<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Paginas\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Páginas: tabela paginas (de domínio, com scoping por freguesia).
 */
class Paginas extends TenantScopedTable {}
