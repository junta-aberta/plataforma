<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Social;

use RuntimeException;

/**
 * A refusal or a failure of the Graph API of Meta. The code is Meta's
 * (FacebookException::INVALID_TOKEN: the token is no longer valid).
 */
class FacebookException extends RuntimeException {

/**
 * Code of Meta for a token that is no longer valid (expired, revoked, the
 * person lost access to the page).
 *
 * @var int
 */
    public const INVALID_TOKEN = 190;

/**
 * Whether the page must be connected again.
 *
 * @return bool
 */
    public function isInvalidToken(): bool {
        return $this->getCode() === self::INVALID_TOKEN;
    }

}
