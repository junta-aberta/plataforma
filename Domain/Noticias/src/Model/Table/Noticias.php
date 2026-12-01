<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Noticias\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Notícias: tabela noticias (de domínio, com scoping por freguesia).
 */
class Noticias extends TenantScopedTable {}
