<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Directory\Model\Entity;

use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * An entity or contact of the directory.
 */
class DirectoryEntry extends Entity {

/**
 * Category label (pt-PT), from Directory.categories.
 *
 * @return string
 */
    public function categoryLabel(): string {
        return (string)(Configure::read('Directory.categories.' . $this->category) ?? $this->category);
    }

/**
 * Phone number for a tel: link (digits and +, without spaces).
 *
 * @return string
 */
    public function phoneLink(): string {
        return (string)preg_replace('/[^0-9+]/', '', (string)$this->phone);
    }

}
