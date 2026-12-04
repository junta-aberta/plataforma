<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Model\Entity;

use Domain\Cemetery\Model\Table\CemeteryBurials;
use Nata\ORM\Entity;

/**
 * A person buried in a plot.
 */
class CemeteryBurial extends Entity {

/**
 * Label of what took the remains out (pt-PT), or null while still buried.
 *
 * @return string|null
 */
    public function removalLabel(): ?string {
        if ($this->removal_kind === null || $this->removal_kind === '') {
            return null;
        }

        return CemeteryBurials::REMOVALS[(string)$this->removal_kind] ?? (string)$this->removal_kind;
    }

/**
 * Whether the remains are still in the plot.
 *
 * @return bool
 */
    public function isStillBuried(): bool {
        return CemeteryConcession::ymd($this->get('removed_on')) === null;
    }

/**
 * Years of birth and death as shown in the public search: "1931–2019", "†
 * 2019" or "".
 *
 * @return string
 */
    public function lifeYears(): string {
        $born = CemeteryConcession::ymd($this->get('born_on'));
        $died = CemeteryConcession::ymd($this->get('died_on'));
        if ($born !== null && $died !== null) {
            return substr($born, 0, 4) . '–' . substr($died, 0, 4);
        }

        return $died !== null ? '† ' . substr($died, 0, 4) : '';
    }

}
