<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Requests\Model\Entity;

use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * A message of the contact form (question, suggestion or complaint).
 */
class ContactRequest extends Entity {

/**
 * Type label (pt-PT), from Requests.types.
 *
 * @return string
 */
    public function typeLabel(): string {
        return (string)(Configure::read('Requests.types.' . $this->type) ?? $this->type);
    }

}
