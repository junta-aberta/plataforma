<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\View;

use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * Dates in pt-PT in the display timezone, periods, and plain text as escaped
 * paragraphs.
 */
class ContentHelperTest extends TestCase {

/**
 * UTC values are shown in Lisbon time (summer time included).
 *
 * @return void
 */
    public function testDatesInTheDisplayTimezone(): void {
        $this->assertSame('15 de julho de 2027', Content::format('2027-07-15 10:00:00'));
        $this->assertSame('15 de julho de 2027, às 11:00', Content::format('2027-07-15 10:00:00', 'datetime'), 'WEST: UTC+1.');
        $this->assertSame('15 de janeiro de 2027, às 10:00', Content::format('2027-01-15 10:00:00', 'datetime'), 'WET: UTC+0.');
        $this->assertSame('1 de agosto de 2027', Content::format('2027-07-31 23:30:00'), 'The local day, not the UTC day.');
        $this->assertSame('15 de julho de 2027', Content::format(new DateTimeImmutable('2027-07-15 10:00:00', new DateTimeZone('UTC'))));
        $this->assertSame('', Content::format(null));
        $this->assertSame('', Content::format('não é uma data'));
    }

/**
 * Periods: one day, several days, without an end.
 *
 * @return void
 */
    public function testPeriods(): void {
        $this->assertSame('13 de dezembro de 2027, das 10:00 às 19:00', Content::formatPeriod('2027-12-13 10:00:00', '2027-12-13 19:00:00'));
        $this->assertSame('de 13 de dezembro de 2027, às 10:00 a 14 de dezembro de 2027, às 19:00', Content::formatPeriod('2027-12-13 10:00:00', '2027-12-14 19:00:00'));
        $this->assertSame('13 de dezembro de 2027, às 10:00', Content::formatPeriod('2027-12-13 10:00:00', null));
        $this->assertSame('13 de dezembro de 2027, às 10:00', Content::formatPeriod('2027-12-13 10:00:00', '2027-12-13 09:00:00'), 'An end before the start is ignored.');
    }

/**
 * Paragraphs: escaped, a blank line separates them, a single break is <br>.
 *
 * @return void
 */
    public function testParagraphs(): void {
        $this->assertSame("<p>Um.</p>\n<p>Dois<br>\ntrês &lt;b&gt;.</p>", Content::toParagraphs("Um.\r\n\r\n  \r\nDois\ntrês <b>."));
        $this->assertSame('<p class="x">Só um.</p>', Content::toParagraphs('  Só um.  ', 'x'));
        $this->assertSame('', Content::toParagraphs("  \n "));
    }

}
