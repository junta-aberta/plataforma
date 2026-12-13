<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Personalities\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use Nata\ORM\Entity;
use Personalities\Model\Table\Personalities;

/**
 * A personality of the freguesia, with the photo (HasPhotosTrait: the cover).
 */
class Personality extends Entity {

    use HasPhotosTrait;

/**
 * Whether they have a page of their own: only with a biography.
 *
 * @return bool
 */
    public function hasPage(): bool {
        return trim((string)$this->get('biography')) !== '';
    }

/**
 * Address of their page or, without one, of their card on the list.
 *
 * @return string
 */
    public function url(): string {
        return $this->hasPage() ? '/personalidades/' . $this->get('slug') : '/personalidades#' . $this->anchor();
    }

/**
 * Id of their card on the list.
 *
 * @return string
 */
    public function anchor(): string {
        return 'personalidade-' . $this->get('slug');
    }

/**
 * Whether they are (as far as the junta says) alive: no year of death.
 *
 * @return bool
 */
    public function isLiving(): bool {
        return $this->get('died_year') === null || (string)$this->get('died_year') === '';
    }

/**
 * The years as people read them: «1890–1965», «n. 1950», «m. 1910», or ''.
 *
 * @return string
 */
    public function years(): string {
        $born = (string)$this->get('born_year');
        $died = (string)$this->get('died_year');
        if ($born !== '' && $died !== '') {
            return $born . '–' . $died;
        }
        if ($born !== '') {
            return 'n. ' . $born;
        }

        return $died !== '' ? 'm. ' . $died : '';
    }

/**
 * The years for screen readers: «1890 a 1965», «nascido em 1950», or ''.
 *
 * @return string
 */
    public function yearsSpoken(): string {
        $born = (string)$this->get('born_year');
        $died = (string)$this->get('died_year');
        if ($born !== '' && $died !== '') {
            return $born . ' a ' . $died;
        }
        if ($born !== '') {
            return 'nascimento em ' . $born;
        }

        return $died !== '' ? 'morte em ' . $died : '';
    }

/**
 * Label of their kind (pt-PT).
 *
 * @return string
 */
    public function kindLabel(): string {
        return Personalities::KINDS[(string)$this->get('kind')]['label'] ?? '';
    }

/**
 * Slug of their kind, for the public filter.
 *
 * @return string
 */
    public function kindSlug(): string {
        return Personalities::KINDS[(string)$this->get('kind')]['slug'] ?? '';
    }

/**
 * The summary or, without one, the first paragraph of the biography.
 *
 * @return string
 */
    public function excerpt(): string {
        $summary = trim((string)$this->get('summary'));
        if ($summary !== '') {
            return $summary;
        }

        return trim((string)preg_replace('/\R\s*\R.*/su', '', trim((string)$this->get('biography'))));
    }

}
