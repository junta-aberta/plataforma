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
use Domain\News\Model\Table\NewsItems;
use Nata\ORM\Entity;

/**
 * A news item (NewsItems): its state, from the stored status, the date and the
 * trash; with an optional image.
 */
class NewsItem extends Entity {

    use HasImageTrait;

/**
 * State => label (pt-PT), as shown in the management area.
 *
 * @var array<string, string>
 */
    public const STATE_LABELS = [
        'draft' => 'Rascunho',
        'pending' => 'Pendente de revisão',
        'scheduled' => 'Agendada',
        'published' => 'Publicada',
        'private' => 'Privada',
        'trash' => 'No lixo',
    ];

/**
 * State: draft, pending, scheduled, published, private or trash.
 *
 * @return string
 */
    public function state(): string {
        if ($this->get('trashed_at')) {
            return 'trash';
        }
        $status = (string)($this->get('status') ?: NewsItems::STATUS_DRAFT);
        if ($status === NewsItems::STATUS_PUBLISHED && $this->isFuture()) {
            return 'scheduled';
        }

        return isset(self::STATE_LABELS[$status]) ? $status : 'draft';
    }

/**
 * Label of the state (pt-PT).
 *
 * @return string
 */
    public function statusLabel(): string {
        return self::STATE_LABELS[$this->state()];
    }

/**
 * Whether the publication date is in the future.
 *
 * @return bool
 */
    public function isFuture(): bool {
        $publishedAt = Content::toDisplayTimezone($this->get('published_at'));

        return $publishedAt !== null && $publishedAt > new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

/**
 * Whether it is out (published or private, with its date in the past, not in
 * the trash): it has a public address.
 *
 * @return bool
 */
    public function isOut(): bool {
        return in_array($this->state(), ['published', 'private'], true) && $this->get('published_at') !== null && !$this->isFuture();
    }

/**
 * Whether it was already published or scheduled (its changes go out as they
 * are saved).
 *
 * @return bool
 */
    public function isPublishedOrScheduled(): bool {
        return in_array($this->state(), ['published', 'scheduled', 'private'], true);
    }

}
