<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Model\Entity;

use Nata\ORM\Entity;
use Whistleblowing\Service\Reports;

/**
 * A report of the junta's internal reporting channel.
 */
class WhistleblowingReport extends Entity {

/**
 * The state as the site writes it.
 *
 * @return string
 */
    public function statusLabel(): string {
        return Reports::STATUSES[(string)$this->get('status')] ?? (string)$this->get('status');
    }

/**
 * What it is about, as the site writes it.
 *
 * @return string
 */
    public function categoryLabel(): string {
        return Reports::CATEGORIES[(string)$this->get('category')] ?? (string)$this->get('category');
    }

/**
 * How it was made, as the site writes it.
 *
 * @return string
 */
    public function channelLabel(): string {
        return Reports::CHANNELS[(string)$this->get('channel')] ?? (string)$this->get('channel');
    }

/**
 * Whether whoever reported gave no name.
 *
 * @return bool
 */
    public function isAnonymous(): bool {
        return trim((string)$this->get('name')) === '' && trim((string)$this->get('email')) === '' && trim((string)$this->get('phone')) === '';
    }

/**
 * Whether it is concluded or filed.
 *
 * @return bool
 */
    public function isClosed(): bool {
        return in_array((string)$this->get('status'), [Reports::CLOSED, Reports::DISMISSED], true);
    }

}
