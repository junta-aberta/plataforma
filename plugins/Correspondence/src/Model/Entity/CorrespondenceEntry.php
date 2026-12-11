<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Correspondence\Model\Entity;

use Correspondence\Model\Table\CorrespondenceEntries;
use Nata\ORM\Entity;

/**
 * An entry of the register of the correspondence.
 */
class CorrespondenceEntry extends Entity {

/**
 * The number as written: «E-12/2026», «S-7/2026».
 *
 * @return string
 */
    public function code(): string {
        return sprintf('%s-%d/%d', CorrespondenceEntries::PREFIXES[(string)$this->get('direction')] ?? '?', (int)$this->get('number'), (int)$this->get('year'));
    }

/**
 * The direction as written.
 *
 * @return string
 */
    public function directionLabel(): string {
        return CorrespondenceEntries::DIRECTIONS[(string)$this->get('direction')] ?? (string)$this->get('direction');
    }

/**
 * How it came or went, as written.
 *
 * @return string
 */
    public function mediumLabel(): string {
        return CorrespondenceEntries::MEDIUMS[(string)$this->get('medium')] ?? (string)$this->get('medium');
    }

/**
 * Whether it is an incoming entry not yet handled.
 *
 * @return bool
 */
    public function isPending(): bool {
        return (string)$this->get('direction') === CorrespondenceEntries::IN && $this->get('done_on') === null;
    }

/**
 * Whether it is pending past its deadline.
 *
 * @param string $today Today (Y-m-d).
 * @return bool
 */
    public function isOverdue(string $today): bool {
        return $this->isPending() && $this->get('due_on') !== null && CorrespondenceEntries::ymd($this->get('due_on')) < $today;
    }

}
