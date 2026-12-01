<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Exception;

use LogicException;

/**
 * Lançada quando o schema de uma tabela de domínio não cumpre as regras de tenancy (tenant_id NOT NULL indexado, UNIQUE começados por tenant_id).
 */
class SchemaTenantInvalidoException extends LogicException {
}
