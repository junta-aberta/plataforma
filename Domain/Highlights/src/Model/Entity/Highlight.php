<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Highlights\Model\Entity;

use App\Core\Files\HasImageTrait;
use Nata\ORM\Entity;

/**
 * A highlight of the home page: a title, a link and, optionally, a label, a
 * text and an image. The highlight "em grande" shows its image large only when
 * hasLargeImage(); otherwise it is a large block of text.
 */
class Highlight extends Entity {

    use HasImageTrait;

/**
 * Whether the link leaves the site (it opens as a normal link, with rel=noopener).
 *
 * @return bool
 */
    public function isExternal(): bool {
        return preg_match('#^https?://#i', (string)$this->link_url) === 1;
    }

}
