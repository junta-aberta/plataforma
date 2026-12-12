<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Home;

use App\Core\Home\NoticeStrip;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * When, in the notices of the next days: today, tomorrow or the day of the
 * week, the short month, the hours; under way, until when; whole days.
 */
class NoticeStripTest extends TestCase {

/**
 * A moment and a day: «Amanhã, 14 jan., 9h00–13h00».
 *
 * @return void
 */
    public function testWhen(): void {
        // Wednesday, 13 January 2027, 10:00 in Lisbon (UTC in winter).
        $now = new DateTimeImmutable('2027-01-13 10:00:00', new DateTimeZone('UTC'));

        $this->assertSame('Hoje, 13 jan., 14h00–17h30', NoticeStrip::when('2027-01-13 14:00:00', '2027-01-13 17:30:00', $now));
        $this->assertSame('Amanhã, 14 jan., 9h00–13h00', NoticeStrip::when('2027-01-14 09:00:00', '2027-01-14 13:00:00', $now));
        $this->assertSame('Domingo, 17 jan., 9h00', NoticeStrip::when('2027-01-17 09:00:00', null, $now));
        $this->assertSame('Sexta, 15 jan., 9h00 a domingo, 17 jan., 18h00', NoticeStrip::when('2027-01-15 09:00:00', '2027-01-17 18:00:00', $now));
        $this->assertSame('Terça, 4 jan. 2028, 9h00', NoticeStrip::when('2028-01-04 09:00:00', null, $now), 'Another year.');
        // Summer time: the hour in Lisbon.
        $this->assertSame('Quarta, 2 jun., 9h00', NoticeStrip::when('2027-06-02 08:00:00', null, $now));

        // Under way.
        $this->assertSame('Até às 13h00', NoticeStrip::when('2027-01-13 08:00:00', '2027-01-13 13:00:00', $now));
        $this->assertSame('Até amanhã, 14 jan., 18h00', NoticeStrip::when('2027-01-12 08:00:00', '2027-01-14 18:00:00', $now));
        $this->assertSame('Em vigor', NoticeStrip::when(null, null, $now));
        $this->assertSame('Em vigor', NoticeStrip::when('2027-01-10 08:00:00', null, $now));
    }

/**
 * Whole days: one, several in a row, several apart.
 *
 * @return void
 */
    public function testDays(): void {
        $now = new DateTimeImmutable('2027-01-13 10:00:00', new DateTimeZone('UTC'));

        $this->assertSame('Hoje, 13 jan.', NoticeStrip::days(['2027-01-13'], $now));
        $this->assertSame('De amanhã, 14 jan., a sábado, 16 jan.', NoticeStrip::days(['2027-01-14', '2027-01-15', '2027-01-16'], $now));
        $this->assertSame('Sexta, 15 jan., e segunda, 18 jan.', NoticeStrip::days(['2027-01-15', '2027-01-18'], $now));
    }

}
