<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pharmacies\Model\Entity;

use Nata\ORM\Entity;

/**
 * A pharmacy.
 */
class Pharmacy extends Entity {

/**
 * The phone number for a tel: link (digits and +).
 *
 * @return string
 */
    public function phoneLink(): string {
        return (string)preg_replace('/[^0-9+]/', '', (string)$this->phone);
    }

}
