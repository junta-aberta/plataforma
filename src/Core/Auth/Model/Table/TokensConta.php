<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Links de uso único das contas (só o hash do token é guardado). Tabela de domínio.
 */
class TokensConta extends TenantScopedTable {}
