<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Agenda\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Agenda: tabela eventos (de domínio, com scoping por freguesia).
 */
class Eventos extends TenantScopedTable {}
