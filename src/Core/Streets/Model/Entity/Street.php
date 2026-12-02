<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets\Model\Entity;

use Nata\ORM\Entity;

/**
 * A street of the freguesia.
 */
class Street extends Entity {

/**
 * Text of a suggestion in an address field: "Rua da Escola, 0000-001".
 *
 * @return string
 */
    public function suggestion(): string {
        return trim((string)$this->name . ($this->postal_code ? ', ' . $this->postal_code : ''));
    }

/**
 * First letter of the name, for the alphabetical index (without accents).
 *
 * @return string
 */
    public function initial(): string {
        $first = mb_strtoupper(mb_substr(trim((string)$this->name), 0, 1));
        $plain = (string)iconv('UTF-8', 'ASCII//TRANSLIT', $first);

        return ctype_alpha($plain) ? $plain : '#';
    }

}
