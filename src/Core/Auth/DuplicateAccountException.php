<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use InvalidArgumentException;

/**
 * Thrown when creating an account with an email (normalized) that already has an account.
 */
class DuplicateAccountException extends InvalidArgumentException {}
