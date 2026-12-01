<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Platform;

use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;

/**
 * PSR-20 clock for TOTP (otphp requires one).
 *
 * By default it is the system clock; with a fixed instant it serves the tests.
 */
final class Clock implements ClockInterface {

/**
 * Builds the clock.
 *
 * @param int|null $fixedInstant Fixed timestamp, or null for the system clock.
 */
    public function __construct(private ?int $fixedInstant = null) {}

/**
 * Current instant (UTC).
 *
 * @return \DateTimeImmutable
 */
    public function now(): DateTimeImmutable {
        if ($this->fixedInstant === null) {
            return new DateTimeImmutable('now', new DateTimeZone('UTC'));
        }

        return (new DateTimeImmutable('@' . $this->fixedInstant))->setTimezone(new DateTimeZone('UTC'));
    }

}
