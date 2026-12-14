<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Outages;

use Outages\Model\Entity\Outage;
use PHPUnit\Framework\TestCase;

/**
 * The affected areas of an outage: one per line on the page, and in one line,
 * separated, where there is no room for a list.
 */
class OutageAreaTest extends TestCase {

/**
 * Two streets written on two lines never run into each other.
 *
 * @return void
 */
    public function testLinesAreSeparated(): void {
        $outage = new Outage(['area' => "Rua do Rio, números 1 a 40\r\nRua do Olival"]);

        $this->assertSame(['Rua do Rio, números 1 a 40', 'Rua do Olival'], $outage->areaLines());
        $this->assertSame('Rua do Rio, números 1 a 40; Rua do Olival', $outage->areaText());
    }

/**
 * Empty lines, spaces and the punctuation at the end of a line go; one line
 * stays as it is.
 *
 * @return void
 */
    public function testTidiesTheLines(): void {
        $outage = new Outage(['area' => "  Lugar da Igreja;  \n\n   Rua  Nova.\n"]);

        $this->assertSame(['Lugar da Igreja;', 'Rua Nova.'], $outage->areaLines());
        $this->assertSame('Lugar da Igreja; Rua Nova', $outage->areaText());
        $this->assertSame('Ruas: A, B. Código postal: 4800-001', (new Outage(['area' => 'Ruas: A, B. Código postal: 4800-001.']))->areaText());
        $this->assertSame([], (new Outage(['area' => null]))->areaLines());
    }

}
