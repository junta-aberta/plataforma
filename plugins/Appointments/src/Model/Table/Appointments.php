<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Appointments\Model\Table;

use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Entity;
use Nata\ORM\Query;

/**
 * Appointments at the junta's desk: table appointments (domain table, scoped
 * by tenant), written by Appointments\Service\Bookings.
 */
class Appointments extends TenantScopedTable {

/**
 * The appointment of a link of the emails, or null.
 *
 * @param string $token Token (43 characters).
 * @return \Nata\ORM\Entity|null
 */
    public function byToken(string $token): ?Entity {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return $this->find()->andWhere(['Appointments.token_hash' => hash('sha256', $token)])->first() ?: null;
    }

/**
 * The appointments of a local day, by time (the agenda of the desk).
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options: `date` (Y-m-d, local).
 * @return \Nata\ORM\Query
 */
    public function findDay(Query $query, array $options): Query {
        $zone = OpeningHours::zone();
        $start = (new DateTimeImmutable((string)$options['date'] . ' 00:00:00', $zone))->setTimezone(new DateTimeZone('UTC'));

        return $query
            ->where([
                'Appointments.starts_at >=' => $start->format('Y-m-d H:i:s'),
                'Appointments.starts_at <' => $start->setTimezone($zone)->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            ])
            ->order(['Appointments.starts_at' => 'ASC', 'Appointments.id' => 'ASC']);
    }

/**
 * The appointments still ahead of an account (booked or waiting), by time.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options: `user_id`.
 * @return \Nata\ORM\Query
 */
    public function findUpcomingOf(Query $query, array $options): Query {
        return $query
            ->where([
                'Appointments.user_id' => (int)$options['user_id'],
                'Appointments.status' => 'booked',
                'Appointments.starts_at >' => gmdate('Y-m-d H:i:s'),
            ])
            ->order(['Appointments.starts_at' => 'ASC']);
    }

}
