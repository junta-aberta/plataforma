<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Model\Entity;

use DateTimeInterface;
use Domain\Cemetery\Model\Table\CemeteryConcessions;
use Nata\ORM\Entity;

/**
 * A concession of a plot.
 */
class CemeteryConcession extends Entity {

/**
 * Kind label (pt-PT).
 *
 * @return string
 */
    public function kindLabel(): string {
        return CemeteryConcessions::KINDS[(string)$this->kind] ?? (string)$this->kind;
    }

/**
 * Whether it is in force on a day (started and not ended).
 *
 * @param string $today Y-m-d.
 * @return bool
 */
    public function isCurrent(string $today): bool {
        $starts = self::ymd($this->get('starts_on'));
        $ends = self::ymd($this->get('ends_on'));

        return $starts !== null && $starts <= $today && ($ends === null || $ends >= $today);
    }

/**
 * A date column as Y-m-d, or null.
 *
 * @param mixed $value Value.
 * @return string|null
 */
    public static function ymd(mixed $value): ?string {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        $value = trim((string)$value);

        return $value === '' ? null : substr($value, 0, 10);
    }

}
