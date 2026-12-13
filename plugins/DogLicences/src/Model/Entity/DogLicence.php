<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace DogLicences\Model\Entity;

use DogLicences\Model\Table\DogLicences;
use Nata\ORM\Entity;

/**
 * A dog licence of the register.
 */
class DogLicence extends Entity {

/**
 * Number as shown («12/2026»).
 *
 * @return string
 */
    public function code(): string {
        return sprintf('%d/%d', (int)$this->number, (int)$this->year);
    }

/**
 * The kind as written («Renovação»).
 *
 * @return string
 */
    public function kindLabel(): string {
        return DogLicences::KINDS[(string)$this->kind] ?? (string)$this->kind;
    }

/**
 * Whether it ended before a day.
 *
 * @param string $today Y-m-d.
 * @return bool
 */
    public function isExpired(string $today): bool {
        return DogLicences::ymd($this->valid_until) < $today;
    }

/**
 * The fee as written («5,00 €»), «Isenta» or ''.
 *
 * @return string
 */
    public function feeLabel(): string {
        if ((string)$this->exemption !== '') {
            return 'Isenta';
        }
        if ($this->fee === null || (string)$this->fee === '') {
            return '';
        }

        return number_format((float)$this->fee, 2, ',', ' ') . ' €';
    }

}
