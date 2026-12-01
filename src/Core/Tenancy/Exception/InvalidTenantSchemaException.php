<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Exception;

use LogicException;

/**
 * Thrown when the schema of a domain table breaks the tenancy rules (tenant_id NOT NULL and indexed, every UNIQUE starting with tenant_id).
 */
class InvalidTenantSchemaException extends LogicException {
}
