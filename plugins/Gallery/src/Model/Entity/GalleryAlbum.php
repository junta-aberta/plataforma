<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Gallery\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use Nata\ORM\Entity;

/**
 * An album of the photo gallery, with its photos (HasPhotosTrait: the cover
 * is shown in the lists; the album's page shows them all).
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $description
 * @property string|null $taken_on Day of the photos (Y-m-d).
 * @property int $published
 */
class GalleryAlbum extends Entity {

    use HasPhotosTrait;

/**
 * Address of the album's public page.
 *
 * @return string
 */
    public function url(): string {
        return '/galeria/' . $this->slug;
    }

}
