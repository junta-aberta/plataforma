<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Highlights\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use Nata\ORM\Entity;

/**
 * A highlight of the home page: a title, a link and, optionally, a label, a
 * text and a photo (HasPhotosTrait). The highlight "em grande" shows its photo
 * large only when hasLargeImage(); otherwise it is a large block of text.
 */
class Highlight extends Entity {

    use HasPhotosTrait;

/**
 * Whether the link leaves the site (it opens as a normal link, with rel=noopener).
 *
 * @return bool
 */
    public function isExternal(): bool {
        return preg_match('#^https?://#i', (string)$this->link_url) === 1;
    }

}
