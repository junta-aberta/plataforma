<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets;

use App\Core\Features\Features;
use App\Core\Streets\Model\Table\Streets;
use InvalidArgumentException;
use Nata\ORM\TableRegistry;

/**
 * The streets of the freguesia for the other modules: suggestions for their
 * address fields (an HTML datalist, templates/http/shared/_streets_datalist.tpl),
 * and the import of the official list.
 */
class StreetList {

/**
 * Id of the datalist the address inputs refer to (attribute list).
 *
 * @var string
 */
    public const DATALIST_ID = 'freguesia-streets';

/**
 * Suggestions for an address field ("Rua da Escola, 0000-001"), or [] when the
 * feature is disabled. Never a restriction: any address can be typed.
 *
 * @return array<int, string>
 */
    public static function suggestions(): array {
        if (!Features::enabled('streets')) {
            return [];
        }

        return array_map(fn ($street) => $street->suggestion(), TableRegistry::get('Streets.Streets')->alphabetical());
    }

/**
 * Attributes of an address input that suggests the streets.
 *
 * @return array<string, string>
 */
    public static function inputAttributes(): array {
        return Features::enabled('streets') ? ['list' => self::DATALIST_ID] : [];
    }

/**
 * Imports streets from text, one per line: "name; postal code; place" (the
 * postal code and the place are optional; a tab or a comma before the postal
 * code also works). Streets already on the list (same name and postal code)
 * are skipped.
 *
 * @param string $text Text pasted.
 * @return array{created: int, skipped: int}
 * @throws \InvalidArgumentException A line with an invalid postal code (nothing is imported).
 */
    public static function import(string $text): array {
        $table = TableRegistry::get('Streets.Streets');
        $rows = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $number => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', preg_split('/\s*[;\t]\s*/u', $line) ?: []);
            if (count($parts) === 1 && preg_match('/^(.+?),\s*(\d{4}-\d{3})(?:\s*,\s*(.+))?$/u', $line, $match)) {
                $parts = [$match[1], $match[2], $match[3] ?? ''];
            }
            $postalCode = $parts[1] ?? '';
            if ($postalCode !== '' && !preg_match(Streets::POSTAL_CODE, $postalCode)) {
                throw new InvalidArgumentException(sprintf('Linha %d: o código postal «%s» não tem o formato 0000-000.', $number + 1, $postalCode));
            }
            $rows[] = ['name' => mb_substr($parts[0], 0, 200), 'postal_code' => $postalCode ?: null, 'locality' => mb_substr($parts[2] ?? '', 0, 100) ?: null];
        }

        $created = 0;
        $skipped = 0;
        foreach ($rows as $row) {
            $postalCondition = $row['postal_code'] === null ? ['Streets.postal_code IS' => null] : ['Streets.postal_code' => $row['postal_code']];
            if ($table->exists(['Streets.name' => $row['name']] + $postalCondition)) {
                $skipped++;
                continue;
            }
            $table->save($row);
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

}
