<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Notices\Model\Entity;

use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Entity;

/**
 * A notice: future, in force or expired.
 */
class Notice extends Entity {

/**
 * Label of the state in the management list (pt-PT).
 *
 * @return string
 */
    public function statusLabel(): string {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $startsAt = Content::toDisplayTimezone($this->get('starts_at'));
        $endsAt = Content::toDisplayTimezone($this->get('ends_at'));
        if ($startsAt !== null && $startsAt > $now) {
            return 'Agendado';
        }
        if ($endsAt !== null && $endsAt < $now) {
            return 'Expirado';
        }

        return 'Em vigor';
    }

}
