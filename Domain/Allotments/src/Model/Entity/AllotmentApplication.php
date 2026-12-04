<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Model\Entity;

use Nata\ORM\Entity;

/**
 * An application to a community garden.
 */
class AllotmentApplication extends Entity {

/**
 * Reference shown to people and in the inbox.
 *
 * @return string
 */
    public function reference(): string {
        return sprintf('Horta: candidatura n.º %d', (int)$this->number);
    }

/**
 * Whether it holds a plot now.
 *
 * @return bool
 */
    public function isHolding(): bool {
        return $this->plot_id !== null && $this->released_on === null;
    }

}
