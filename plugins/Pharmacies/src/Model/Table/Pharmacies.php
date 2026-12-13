<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Model\Table;

use App\Core\Calendar\HolidayCalendar;
use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;

/**
 * Pharmacies of the concelho's schedule: table pharmacies (domain table,
 * scoped by tenant).
 */
class Pharmacies extends TenantScopedTable {

/**
 * Every pharmacy by id: those of this freguesia first, then by name.
 *
 * @return array<int, \Nata\ORM\Entity>
 */
    public function byId(): array {
        $pharmacies = [];
        foreach ($this->find()->order(['Pharmacies.name' => 'ASC'])->toArray() as $pharmacy) {
            $pharmacies[(int)$pharmacy->id] = $pharmacy;
        }

        return $pharmacies;
    }

/**
 * Key of a pharmacy's opening hours (App\Core\Hours\OpeningHours, table
 * special_days).
 *
 * @param int $pharmacyId Pharmacy.
 * @return string
 */
    public static function scheduleKey(int $pharmacyId): string {
        return 'pharmacy-' . $pharmacyId;
    }

/**
 * The opening hours of a pharmacy (outside the shifts).
 *
 * @param \Nata\ORM\Entity $pharmacy Pharmacy.
 * @param \App\Core\Calendar\HolidayCalendar|null $holidays Holidays (one for all the pharmacies of a page).
 * @return \App\Core\Hours\OpeningHours
 */
    public static function openingHours(Entity $pharmacy, ?HolidayCalendar $holidays = null): OpeningHours {
        return new OpeningHours(self::scheduleKey((int)$pharmacy->id), $pharmacy->get('opening_hours'), $pharmacy->get('opening_hours_note'), $holidays);
    }

/**
 * A coordinate as typed («41,4421» or «41.4421»), or null.
 *
 * @param mixed $value Value.
 * @return string|null
 */
    public static function coordinate(mixed $value): ?string {
        $value = str_replace(',', '.', trim((string)$value));
        if ($value === '' || !is_numeric($value)) {
            return null;
        }

        return sprintf('%.6F', (float)$value);
    }

}
