<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Inventory\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use Inventory\Model\Table\InventoryItems;
use Nata\ORM\Entity;

/**
 * An asset of the freguesia, with its photos (HasPhotosTrait).
 */
class InventoryItem extends Entity {

    use HasPhotosTrait;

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
