<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use InvalidArgumentException;

/**
 * Lançada ao criar uma conta com um email (normalizado) que já tem conta.
 */
class ContaDuplicadaException extends InvalidArgumentException {}
