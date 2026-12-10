<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Transit\Service;

/**
 * The names of a GTFS feed as the site shows them. Many feeds write them all
 * in capitals ("CENTRAL DE CAMIONAGEM (ALAMEDA)"), hard to read in a list:
 * those become "Central de Camionagem (Alameda)". A name that already has
 * small letters is kept as the feed writes it.
 */
class GtfsText {

/**
 * Words written in small letters inside a name (Portuguese).
 *
 * @var array<int, string>
 */
    private const SMALL_WORDS = ['a', 'à', 'ao', 'aos', 'as', 'às', 'com', 'da', 'das', 'de', 'do', 'dos', 'e', 'em', 'na', 'nas', 'no', 'nos', 'o', 'os', 'para', 'por', 'via'];

/**
 * Acronyms kept in capitals.
 *
 * @var array<int, string>
 */
    private const ACRONYMS = ['CP', 'CTT', 'EB', 'EN', 'ER', 'ES', 'GNR', 'IC', 'IP', 'PSP', 'SA', 'ZI'];

/**
 * A name in capitals in the usual form; any other name as it is.
 *
 * @param string $text Name from the feed.
 * @return string
 */
    public static function tidy(string $text): string {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if (preg_match('/\p{Ll}/u', $text) || !preg_match('/\p{Lu}.*\p{Lu}/u', $text)) {
            return $text;
        }
        $parts = preg_split('/([\s\-\(\)\/,]+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        $result = '';
        $startsName = true;
        foreach ($parts as $index => $part) {
            if ($index % 2 === 1) {
                $result .= $part;
                // After an opening bracket, " - " or "/", a new name starts.
                $startsName = (bool)preg_match('/[\(\/]|\s-\s|^-$/u', $part) || $result === $part;
                continue;
            }
            if ($part === '') {
                continue;
            }
            $result .= self::_word($part, $startsName, $result === '');
            $startsName = false;
        }

        return $result;
    }

/**
 * The accents a feed left out ("Porto Campanha" → "Porto Campanhã"): each
 * whole word found in the list is written as the list says; a word in small
 * letters matches its form with a capital ("de Famalicao").
 *
 * @param string $text Name.
 * @param array<string, string> $words Word without accents => word with them.
 * @return string
 */
    public static function accents(string $text, array $words): string {
        if ($words === []) {
            return $text;
        }

        return (string)preg_replace_callback('/\p{L}+/u', function (array $match) use ($words): string {
            $word = $match[0];
            if (isset($words[$word])) {
                return $words[$word];
            }
            $capital = mb_strtoupper(mb_substr($word, 0, 1)) . mb_substr($word, 1);
            if ($word === mb_strtolower($word) && isset($words[$capital])) {
                return mb_strtolower($words[$capital]);
            }

            return $word;
        }, $text);
    }

/**
 * One word of a name in capitals.
 *
 * @param string $word Word.
 * @param bool $startsName Whether it is the first word of a name.
 * @param bool $first Whether it is the first word of the text.
 * @return string
 */
    private static function _word(string $word, bool $startsName, bool $first): string {
        if (preg_match('/\d/u', $word) || in_array($word, self::ACRONYMS, true) || preg_match('/^[IVXLC]{2,}$/u', $word)) {
            return $word;
        }
        $lower = mb_strtolower($word);
        // "via" stays small at the start of a bracket too: "(via Toural)".
        if (!$first && (!$startsName || $lower === 'via') && in_array($lower, self::SMALL_WORDS, true)) {
            return $lower;
        }

        return mb_strtoupper(mb_substr($lower, 0, 1)) . mb_substr($lower, 1);
    }

}
