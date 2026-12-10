<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pages\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use Nata\ORM\Entity;

/**
 * An institutional page, with its photos (HasPhotosTrait).
 */
class Page extends Entity {

    use HasPhotosTrait;

}
