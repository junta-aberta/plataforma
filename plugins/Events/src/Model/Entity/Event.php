<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Events\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use Nata\ORM\Entity;

/**
 * An event of the agenda, with its photos (HasPhotosTrait).
 */
class Event extends Entity {

    use HasPhotosTrait;

}
