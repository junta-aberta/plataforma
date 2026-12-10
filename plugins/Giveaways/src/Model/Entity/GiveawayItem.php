<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Giveaways\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use DateTimeInterface;
use Giveaways\Model\Table\GiveawayItems;
use Nata\ORM\Entity;

/**
 * An object offered by a resident, with an optional photo (HasPhotosTrait;
 * always shown as decorative, beside the title).
 */
class GiveawayItem extends Entity {

    use HasPhotosTrait;

/**
 * Label of the category.
 *
 * @return string
 */
    public function categoryLabel(): string {
        return GiveawayItems::CATEGORIES[(string)$this->category] ?? (string)$this->category;
    }

/**
 * Label of the state.
 *
 * @return string
 */
    public function statusLabel(): string {
        return GiveawayItems::STATUSES[(string)$this->status] ?? (string)$this->status;
    }

/**
 * Last day on the site, as Y-m-d.
 *
 * @return string
 */
    public function expiresOn(): string {
        $value = $this->get('expires_on');

        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : substr((string)$value, 0, 10);
    }

/**
 * Whether it is on the site today.
 *
 * @param string $today Today (Y-m-d).
 * @return bool
 */
    public function isPublished(string $today): bool {
        return $this->hidden_at === null && $this->status !== 'given' && $this->expiresOn() >= $today;
    }

}
