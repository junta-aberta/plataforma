<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Content;

/**
 * Kind of a Portuguese phone number, for the note of what a call costs that the
 * law (Decreto-Lei n.º 59/2021) asks to show next to a published number.
 *
 * Read from the first digits: 2 is a fixed line, 91, 92, 93 and 96 are mobile
 * networks, 800 is free. Other numbers (808, 707, 112, short numbers, foreign
 * ones) have no note here: their cost depends on the service.
 */
class PhoneNumbers {

/**
 * Fixed line.
 *
 * @var string
 */
    public const FIXED = 'fixed';

/**
 * Mobile network.
 *
 * @var string
 */
    public const MOBILE = 'mobile';

/**
 * Free call.
 *
 * @var string
 */
    public const FREE = 'free';

/**
 * Notes by kind (pt-PT).
 *
 * @var array<string, string>
 */
    private const NOTES = [
        self::FIXED => 'rede fixa nacional',
        self::MOBILE => 'rede móvel nacional',
        self::FREE => 'chamada gratuita',
    ];

/**
 * Kind of a number.
 *
 * @param string $number Number as written ("253 000 000", "+351 912 345 678").
 * @return string|null One of the constants, or null when not known.
 */
    public static function kind(string $number): ?string {
        $digits = (string)preg_replace('/\D/', '', $number);
        if (str_starts_with($digits, '351') && strlen($digits) === 12) {
            $digits = substr($digits, 3);
        }
        if (strlen($digits) !== 9) {
            return null;
        }
        if (str_starts_with($digits, '800')) {
            return self::FREE;
        }
        if ($digits[0] === '2') {
            return self::FIXED;
        }
        if (in_array(substr($digits, 0, 2), ['91', '92', '93', '96'], true)) {
            return self::MOBILE;
        }

        return null;
    }

/**
 * Note of a number: "rede fixa nacional", ...
 *
 * @param string $number Number.
 * @return string|null Null when not known.
 */
    public static function note(string $number): ?string {
        $kind = self::kind($number);

        return $kind === null ? null : self::NOTES[$kind];
    }

/**
 * One note for a list of contacts: "Chamadas para a rede fixa nacional,
 * exceto SNS 24 e 112." (the kind most numbers have, and the names of the
 * others).
 *
 * @param array<string, string> $numbers Name => number.
 * @return string|null Null when no number has a known kind.
 */
    public static function listNote(array $numbers): ?string {
        $kinds = [];
        foreach ($numbers as $name => $number) {
            $kinds[$name] = self::kind($number);
        }
        $counts = array_count_values(array_filter($kinds));
        if ($counts === []) {
            return null;
        }
        arsort($counts);
        $main = (string)array_key_first($counts);
        $others = array_keys(array_filter($kinds, fn (?string $kind) => $kind !== $main));
        $note = $main === self::FREE ? 'Chamadas gratuitas' : 'Chamadas para a ' . self::NOTES[$main];
        if ($others !== []) {
            $last = array_pop($others);
            $note .= ', exceto ' . ($others === [] ? $last : implode(', ', $others) . ' e ' . $last);
        }

        return $note . '.';
    }

}
