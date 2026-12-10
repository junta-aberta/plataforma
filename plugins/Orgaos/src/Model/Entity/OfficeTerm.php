<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Orgaos\Model\Entity;

use DateTimeInterface;
use Nata\ORM\Entity;

/**
 * A term of office (e.g. 2025–2029).
 */
class OfficeTerm extends Entity {

/**
 * Start date as Y-m-d.
 *
 * @return string
 */
    public function startDate(): string {
        return self::_ymd($this->starts_on);
    }

/**
 * End date as Y-m-d, or ''.
 *
 * @return string
 */
    public function endDate(): string {
        return self::_ymd($this->ends_on);
    }

/**
 * The paragraphs of the president's message (separated by a blank line), or
 * an empty list.
 *
 * @return string[]
 */
    public function messageParagraphs(): array {
        $text = str_replace(["\r\n", "\r"], "\n", trim((string)$this->president_message));
        if ($text === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $text)), fn (string $paragraph): bool => $paragraph !== ''));
    }

/**
 * A date column as Y-m-d.
 *
 * @param mixed $value Value (string or DateTimeInterface).
 * @return string
 */
    private static function _ymd(mixed $value): string {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return substr((string)$value, 0, 10);
    }

}
