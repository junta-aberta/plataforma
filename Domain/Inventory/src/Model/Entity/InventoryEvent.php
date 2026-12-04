<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Inventory\Model\Entity;

use Domain\Inventory\Model\Table\InventoryEvents;
use Nata\ORM\Entity;

/**
 * A record of the history of an asset.
 */
class InventoryEvent extends Entity {

/**
 * Label of the kind.
 *
 * @return string
 */
    public function kindLabel(): string {
        return InventoryEvents::KINDS[(string)$this->kind] ?? (string)$this->kind;
    }

}
