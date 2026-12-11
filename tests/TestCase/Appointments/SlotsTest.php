<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Appointments;

use Appointments\Service\Slots;
use PHPUnit\Framework\TestCase;

/**
 * The free times of a day: every appointment length from the start of each
 * range, ending inside it; a time with every desk taken is not free; nothing
 * before the earliest moment; the hour skipped in March is never offered.
 */
class SlotsTest extends TestCase {

/**
 * A morning and an afternoon, 30-minute appointments.
 *
 * @return void
 */
    public function testRanges(): void {
        $slots = Slots::compute('2026-12-14', [['09:00', '10:30'], ['14:00', '15:10']], [], 30, 1);
        $this->assertSame(['09:00', '09:30', '10:00', '14:00', '14:30'], array_keys($slots), '14:40 would end after 15:10.');
        $this->assertSame(Slots::timestamp('2026-12-14', '09:00'), $slots['09:00']);
    }

/**
 * Desks: a time is free while fewer appointments than desks start then.
 *
 * @return void
 */
    public function testDesks(): void {
        $taken = ['09:00' => 2, '09:30' => 1];
        $this->assertSame(['09:30', '10:00'], array_keys(Slots::compute('2026-12-14', [['09:00', '10:30']], $taken, 30, 2)));
        $this->assertSame(['10:00'], array_keys(Slots::compute('2026-12-14', [['09:00', '10:30']], $taken, 30, 1)));
    }

/**
 * The earliest moment (now plus the notice).
 *
 * @return void
 */
    public function testEarliest(): void {
        $earliest = Slots::timestamp('2026-12-14', '09:40');
        $this->assertSame(['10:00'], array_keys(Slots::compute('2026-12-14', [['09:00', '10:30']], [], 30, 1, $earliest)));
    }

/**
 * Sunday 29 March 2026: 01:00 to 02:00 does not exist in Lisbon.
 *
 * @return void
 */
    public function testChangeOfTime(): void {
        $this->assertNull(Slots::timestamp('2026-03-29', '01:30'));
        $slots = Slots::compute('2026-03-29', [['00:00', '03:00']], [], 30, 1);
        $this->assertSame(['00:00', '00:30', '02:00', '02:30'], array_keys($slots));
        $this->assertSame(1800, $slots['02:00'] - $slots['00:30'], 'Real time: from 00:30 to 02:00 is half an hour.');
    }

}
