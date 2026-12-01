<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Exception;

use LogicException;

/**
 * Thrown when a domain table is used with no tenant set (the context fails closed).
 */
class MissingTenantContextException extends LogicException {

/**
 * Builds the exception with the default message.
 *
 * @param string $message Message.
 */
    public function __construct(string $message = 'No tenant set: domain tables can only be read or written with a tenant (TenantContext::run).') {
        parent::__construct($message);
    }

}
