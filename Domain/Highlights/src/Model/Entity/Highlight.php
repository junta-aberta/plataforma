<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Highlights\Model\Entity;

use Nata\ORM\Entity;

/**
 * A highlight of the home page: an image, a title and a link.
 */
class Highlight extends Entity {

/**
 * Whether the link leaves the site (it opens as a normal link, with rel=noopener).
 *
 * @return bool
 */
    public function isExternal(): bool {
        return preg_match('#^https?://#i', (string)$this->link_url) === 1;
    }

}
