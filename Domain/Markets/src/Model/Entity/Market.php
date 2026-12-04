<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Model\Entity;

use DateTimeInterface;
use Nata\ORM\Entity;

/**
 * A fair or a periodic market.
 */
class Market extends Entity {

/**
 * Whether vendors can apply on a day (applications open and, with a limit,
 * not past it).
 *
 * @param string $today Y-m-d.
 * @return bool
 */
    public function acceptsApplications(string $today): bool {
        if (!$this->applications_open) {
            return false;
        }
        $until = $this->get('applications_until');
        if ($until instanceof DateTimeInterface) {
            $until = $until->format('Y-m-d');
        }
        $until = trim((string)$until);

        return $until === '' || substr($until, 0, 10) >= $today;
    }

}
