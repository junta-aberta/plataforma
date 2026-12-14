<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Http;

/**
 * The page numbers a pagination shows, as in the Ágora pagination
 * (https://zeroheight.com/1be481dc2/p/98f53d-pagination): the first and the
 * last page, the current one and its neighbours, and a gap (null) where pages
 * are left out, so a long list never makes a long row.
 */
class PageNumbers {

/**
 * Pages on each side of the current one.
 *
 * @var int
 */
    public const NEIGHBOURS = 1;

/**
 * Up to this many pages, all of them are shown (they fit in a phone's row
 * with the two arrows).
 *
 * @var int
 */
    public const ALL_UP_TO = 5;

/**
 * The numbers to show, in order, with null for each gap. A gap is never put
 * in place of a single page: that page is shown instead.
 *
 * @param int $page The current page (1-based).
 * @param int $pages How many pages there are.
 * @return array<int, int|null> Page numbers and gaps.
 */
    public static function window(int $page, int $pages): array {
        if ($pages < 1) {
            return [];
        }
        if ($pages <= self::ALL_UP_TO) {
            return range(1, $pages);
        }
        $page = max(1, min($page, $pages));
        $shown = [1, $pages];
        for ($number = $page - self::NEIGHBOURS; $number <= $page + self::NEIGHBOURS; $number++) {
            if ($number >= 1 && $number <= $pages) {
                $shown[] = $number;
            }
        }
        $shown = array_values(array_unique($shown));
        sort($shown);

        $items = [];
        $previous = 0;
        foreach ($shown as $number) {
            if ($number - $previous === 2) {
                $items[] = $number - 1;
            } elseif ($number - $previous > 2) {
                $items[] = null;
            }
            $items[] = $number;
            $previous = $number;
        }

        return $items;
    }
}
