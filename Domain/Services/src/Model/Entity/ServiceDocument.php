<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Model\Entity;

use Nata\ORM\Entity;

/**
 * A document issued for a request (atestado, declaração).
 */
class ServiceDocument extends Entity {

/**
 * Number as printed: "7/2026".
 *
 * @return string
 */
    public function reference(): string {
        return $this->number . '/' . $this->year;
    }

/**
 * Verification code as printed: "ABCD-EFGH-JKLM".
 *
 * @return string
 */
    public function formattedCode(): string {
        return implode('-', str_split((string)$this->verification_code, 4));
    }

}
