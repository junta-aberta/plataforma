<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Activity\Model\Entity;

use Activity\Model\Table\ActivityEntries;
use DateTimeInterface;
use App\Core\Files\HasPhotosTrait;
use Nata\ORM\Entity;

/**
 * A piece of work done by the junta, with its photos (HasPhotosTrait).
 */
class ActivityEntry extends Entity {

    use HasPhotosTrait;

/**
 * Label of its category (pt-PT).
 *
 * @return string
 */
    public function categoryLabel(): string {
        return ActivityEntries::CATEGORIES[(string)$this->get('category')]['label'] ?? '';
    }

/**
 * Slug of its category, for the public filter.
 *
 * @return string
 */
    public function categorySlug(): string {
        return ActivityEntries::CATEGORIES[(string)$this->get('category')]['slug'] ?? '';
    }

/**
 * Its month, "AAAA-MM" (for the headings of the list).
 *
 * @return string
 */
    public function month(): string {
        $day = $this->get('done_on');

        return substr($day instanceof DateTimeInterface ? $day->format('Y-m-d') : (string)$day, 0, 7);
    }

/**
 * The first paragraph of its text, for the lists and the sharing.
 *
 * @return string
 */
    public function excerpt(): string {
        return trim((string)preg_replace('/\R\s*\R.*/su', '', trim((string)$this->get('body'))));
    }

}
