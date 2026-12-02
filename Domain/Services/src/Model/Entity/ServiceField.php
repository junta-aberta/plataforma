<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Model\Entity;

use Domain\Services\Model\Table\ServiceFields;
use Nata\ORM\Entity;

/**
 * A field of the online form of a service.
 */
class ServiceField extends Entity {

/**
 * Type label (pt-PT).
 *
 * @return string
 */
    public function typeLabel(): string {
        return ServiceFields::TYPES[(string)$this->type] ?? (string)$this->type;
    }

/**
 * Choices of a 'choice' field, one per line of options.
 *
 * @return array<int, string>
 */
    public function choices(): array {
        return Service::lines((string)$this->options);
    }

}
