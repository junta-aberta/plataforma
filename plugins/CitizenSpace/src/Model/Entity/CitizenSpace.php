<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace CitizenSpace\Model\Entity;

use CitizenSpace\Service\Catalogue;
use Nata\ORM\Entity;

/**
 * The Espaço Cidadão of the junta.
 */
class CitizenSpace extends Entity {

/**
 * Keys of the catalogue's services it offers (only those still in the
 * catalogue).
 *
 * @return array<int, string>
 */
    public function serviceKeys(): array {
        return array_values(array_intersect(self::_list($this->get('services')), array_keys(Catalogue::services())));
    }

/**
 * Keys of the counters next to it (only known ones).
 *
 * @return array<int, string>
 */
    public function counterKeys(): array {
        return array_values(array_intersect(self::_list($this->get('counters')), array_keys(Catalogue::counters())));
    }

/**
 * The other services, one per line, without the empty lines.
 *
 * @return array<int, string>
 */
    public function otherServices(): array {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$this->get('other_services')) ?: []), fn (string $line): bool => $line !== ''));
    }

/**
 * Its phone for a tel: link (digits and +).
 *
 * @return string
 */
    public function phoneLink(): string {
        return (string)preg_replace('/[^0-9+]/', '', (string)$this->get('phone'));
    }

/**
 * A stored JSON list (string or array) as a list of strings.
 *
 * @param mixed $value Value.
 * @return array<int, string>
 */
    private static function _list(mixed $value): array {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? array_values(array_map('strval', $value)) : [];
    }

}
