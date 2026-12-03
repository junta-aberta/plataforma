<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Model\Entity;

use App\Core\Files\HasImageTrait;
use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Entity;

/**
 * A news item: a draft (no publication date), scheduled (future date) or
 * published; with an optional image.
 */
class NewsItem extends Entity {

    use HasImageTrait;

/**
 * Label of the state in the management list (pt-PT).
 *
 * @return string
 */
    public function statusLabel(): string {
        $publishedAt = Content::toDisplayTimezone($this->get('published_at'));
        if ($publishedAt === null) {
            return 'Rascunho';
        }

        return $publishedAt > new DateTimeImmutable('now', new DateTimeZone('UTC')) ? 'Agendada' : 'Publicada';
    }

}
