<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Exception;

use LogicException;

/**
 * Thrown when an operation would read or write data of another tenant.
 */
class TenantViolationException extends LogicException {
}
