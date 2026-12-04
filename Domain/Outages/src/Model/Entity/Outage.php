<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Outages\Model\Entity;

use Domain\Outages\Model\Table\Outages;
use Nata\ORM\Entity;

/**
 * A planned outage.
 */
class Outage extends Entity {

/**
 * Label of the kind.
 *
 * @return string
 */
    public function kindLabel(): string {
        return Outages::KINDS[(string)$this->kind] ?? (string)$this->kind;
    }

}
