<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Requests\Model\Entity;

use Domain\Requests\Model\Table\ContactRequests;
use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * A message of the contact form (question, suggestion or complaint).
 */
class ContactRequest extends Entity {

/**
 * Status label (pt-PT).
 *
 * @return string
 */
    public function statusLabel(): string {
        return ContactRequests::STATUS_LABELS[(string)$this->status] ?? (string)$this->status;
    }

/**
 * Type label (pt-PT), from Requests.types.
 *
 * @return string
 */
    public function typeLabel(): string {
        return (string)(Configure::read('Requests.types.' . $this->type) ?? $this->type);
    }

}
