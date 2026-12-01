<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Exception;

use LogicException;

/**
 * Lançada quando uma operação tentaria ler ou escrever dados de outro tenant.
 */
class TenantViolacaoException extends LogicException {
}
