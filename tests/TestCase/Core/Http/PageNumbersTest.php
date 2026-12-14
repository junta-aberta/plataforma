<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Http;

use App\Core\Http\PageNumbers;
use PHPUnit\Framework\TestCase;

/**
 * The page numbers of the pagination: first, last, the current one with its
 * neighbours, and gaps.
 */
class PageNumbersTest extends TestCase {

/**
 * Few pages: all of them, no gap.
 *
 * @return void
 */
    public function testFewPagesAreAllShown(): void {
        $this->assertSame([1], PageNumbers::window(1, 1));
        $this->assertSame([1, 2, 3, 4, 5], PageNumbers::window(1, 5));
        $this->assertSame([1, 2, 3, 4, 5], PageNumbers::window(3, 5));
    }

/**
 * Many pages: gaps on the sides of the current one, never in place of a
 * single page.
 *
 * @return void
 */
    public function testManyPagesHaveGaps(): void {
        $this->assertSame([1, 2, null, 20], PageNumbers::window(1, 20));
        $this->assertSame([1, 2, 3, 4, null, 20], PageNumbers::window(3, 20));
        $this->assertSame([1, null, 9, 10, 11, null, 20], PageNumbers::window(10, 20));
        $this->assertSame([1, null, 19, 20], PageNumbers::window(20, 20));
        $this->assertSame([1, null, 17, 18, 19, 20], PageNumbers::window(18, 20));
    }

/**
 * A page outside the list is brought back into it; no pages, no numbers.
 *
 * @return void
 */
    public function testOutOfRange(): void {
        $this->assertSame([1, null, 9, 10], PageNumbers::window(99, 10));
        $this->assertSame([], PageNumbers::window(1, 0));
    }
}
