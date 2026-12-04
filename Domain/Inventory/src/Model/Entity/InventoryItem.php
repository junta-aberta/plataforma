<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Inventory\Model\Entity;

use Domain\Inventory\Model\Table\InventoryItems;
use Nata\ORM\Entity;

/**
 * An asset of the freguesia.
 */
class InventoryItem extends Entity {

/**
 * Label of the category.
 *
 * @return string
 */
    public function categoryLabel(): string {
        return InventoryItems::CATEGORIES[(string)$this->category] ?? (string)$this->category;
    }

/**
 * Label of the state.
 *
 * @return string
 */
    public function statusLabel(): string {
        return InventoryItems::STATUSES[(string)$this->status] ?? (string)$this->status;
    }

/**
 * Inventory number as shown (n.º 0012).
 *
 * @return string
 */
    public function reference(): string {
        return sprintf('%04d', (int)$this->number);
    }

}
