<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Highlights\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeZone;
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

/**
 * Whether the highlight has ended (its end has passed): it is no longer on the
 * site, and the management shows it as ended.
 *
 * @param \DateTimeImmutable|null $now Now; null: the current time.
 * @return bool
 */
    public function hasEnded(?DateTimeImmutable $now = null): bool {
        return self::isPast($this->ends_at, $now);
    }

/**
 * Whether an end (a value of ends_at, UTC) has passed; never for no end.
 *
 * @param mixed $end End.
 * @param \DateTimeImmutable|null $now Now; null: the current time.
 * @return bool
 */
    public static function isPast(mixed $end, ?DateTimeImmutable $now = null): bool {
        $moment = Content::toDisplayTimezone($end);

        return $moment !== null && $moment <= ($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')));
    }

}
