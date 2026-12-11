<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Appointments\Model\Entity;

use Appointments\Service\Bookings;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\ORM\Entity;

/**
 * An appointment at the junta's desk.
 */
class Appointment extends Entity {

/**
 * The state as the site writes it.
 *
 * @return string
 */
    public function statusLabel(): string {
        return Bookings::STATUSES[(string)$this->get('status')] ?? (string)$this->get('status');
    }

/**
 * Whether it is still ahead.
 *
 * @return bool
 */
    public function isAhead(): bool {
        $value = $this->get('starts_at');
        $moment = $value instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($value) : new DateTimeImmutable((string)$value, new DateTimeZone('UTC'));

        return $moment > new DateTimeImmutable('now');
    }

/**
 * Whether the person can still cancel it (waiting or booked, ahead).
 *
 * @return bool
 */
    public function canCancel(): bool {
        return in_array((string)$this->get('status'), [Bookings::PENDING, Bookings::BOOKED], true) && $this->isAhead();
    }

}
