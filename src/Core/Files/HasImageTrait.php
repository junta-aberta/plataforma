<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Files;

/**
 * An entity with an optional public image (columns image_path, image_alt,
 * image_decorative, image_width and image_height).
 */
trait HasImageTrait {

/**
 * Whether its image has neither a description nor the mark "decorative" given
 * by whoever sent it: the management shows it as "descrição em falta".
 *
 * @return bool
 */
    public function lacksImageDescription(): bool {
        return (string)$this->get('image_path') !== '' && !$this->get('image_decorative') && trim((string)$this->get('image_alt')) === '';
    }

/**
 * Whether its image is good for the large use (size and proportion).
 *
 * @return bool
 */
    public function hasLargeImage(): bool {
        return (string)$this->get('image_path') !== ''
            && ResponsiveImages::isLargeEnough($this->get('image_width') ? (int)$this->get('image_width') : null, $this->get('image_height') ? (int)$this->get('image_height') : null);
    }

}
