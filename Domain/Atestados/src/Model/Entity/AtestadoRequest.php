<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Atestados\Model\Entity;

use Domain\Atestados\Model\Table\AtestadoRequests;
use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * An atestado request of a fregues.
 */
class AtestadoRequest extends Entity {

/**
 * Status label (pt-PT).
 *
 * @return string
 */
    public function statusLabel(): string {
        return AtestadoRequests::STATUS_LABELS[(string)$this->status] ?? (string)$this->status;
    }

/**
 * Name of the type (pt-PT), from Atestados.types.
 *
 * @return string
 */
    public function typeLabel(): string {
        return (string)(Configure::read('Atestados.types.' . $this->type . '.label') ?? $this->type);
    }

/**
 * Number as printed: "7/2026" (null before it is issued).
 *
 * @return string|null
 */
    public function reference(): ?string {
        return $this->number ? $this->number . '/' . $this->year : null;
    }

/**
 * Verification code as printed: "ABCD-EFGH-JKLM".
 *
 * @return string|null
 */
    public function formattedCode(): ?string {
        return $this->verification_code ? implode('-', str_split((string)$this->verification_code, 4)) : null;
    }

}
