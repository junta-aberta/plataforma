<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Files;

use Nata\ORM\Entity;

/**
 * An entity of a content with photos (App\Core\Files\Photos): its cover, the
 * others (the gallery) and what the management warns about.
 */
trait HasPhotosTrait {

/**
 * The cover: the featured photo, or the first.
 *
 * @return \Nata\ORM\Entity|null
 */
    public function cover(): ?Entity {
        return Photos::cover($this);
    }

/**
 * All its photos, in order (the cover too).
 *
 * @return array<int, \Nata\ORM\Entity>
 */
    public function allPhotos(): array {
        return Photos::of($this);
    }

/**
 * The photos other than the cover (the gallery of its page).
 *
 * @return array<int, \Nata\ORM\Entity>
 */
    public function galleryPhotos(): array {
        return Photos::gallery($this);
    }

/**
 * Whether one of its photos has no description: the management shows it as
 * "descrição em falta".
 *
 * @return bool
 */
    public function lacksImageDescription(): bool {
        foreach (Photos::of($this) as $photo) {
            if (trim((string)$photo->description) === '') {
                return true;
            }
        }

        return false;
    }

/**
 * Whether its cover is good for the large use (size and proportion).
 *
 * @return bool
 */
    public function hasLargeImage(): bool {
        $cover = $this->cover();

        return $cover !== null && ResponsiveImages::isLargeEnough($cover->width ? (int)$cover->width : null, $cover->height ? (int)$cover->height : null);
    }

}
