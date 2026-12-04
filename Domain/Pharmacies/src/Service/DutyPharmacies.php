<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pharmacies\Service;

use App\Core\Calendar\BusinessDays;
use App\Core\Features\Features;
use DateTimeImmutable;
use Nata\ORM\TableRegistry;

/**
 * The pharmacies on duty: today's and the next days', each shift with its
 * pharmacy, and where the schedule comes from (configuration of the feature
 * 'pharmacies': source_name, source_url).
 */
class DutyPharmacies {

/**
 * The shifts of today, each with its pharmacy.
 *
 * @return array<int, array{shift: \Nata\ORM\Entity, pharmacy: \Nata\ORM\Entity}>
 */
    public function today(): array {
        return $this->_withPharmacies(TableRegistry::get('Pharmacies.PharmacyShifts')->onDay(BusinessDays::today()));
    }

/**
 * The shifts from today to the next $days days, each with its pharmacy.
 *
 * @param int $days Days after today.
 * @return array<int, array{shift: \Nata\ORM\Entity, pharmacy: \Nata\ORM\Entity}>
 */
    public function upcoming(int $days): array {
        $today = BusinessDays::today();
        $until = (new DateTimeImmutable($today))->modify(sprintf('+%d days', $days))->format('Y-m-d');
        $shifts = TableRegistry::get('Pharmacies.PharmacyShifts')->find('from', ['from' => $today])
            ->andWhere(['PharmacyShifts.starts_on <=' => $until])
            ->toArray();

        return $this->_withPharmacies($shifts);
    }

/**
 * Where the schedule comes from.
 *
 * @return array{name: string, url: string}
 */
    public function source(): array {
        $config = Features::config('pharmacies');

        return ['name' => trim((string)($config['source_name'] ?? '')), 'url' => trim((string)($config['source_url'] ?? ''))];
    }

/**
 * Pairs each shift with its pharmacy (a shift whose pharmacy is gone is left
 * out).
 *
 * @param array<int, \Nata\ORM\Entity> $shifts Shifts.
 * @return array<int, array{shift: \Nata\ORM\Entity, pharmacy: \Nata\ORM\Entity}>
 */
    private function _withPharmacies(array $shifts): array {
        if ($shifts === []) {
            return [];
        }
        $pharmacies = TableRegistry::get('Pharmacies.Pharmacies')->byId();
        $rows = [];
        foreach ($shifts as $shift) {
            if (isset($pharmacies[(int)$shift->pharmacy_id])) {
                $rows[] = ['shift' => $shift, 'pharmacy' => $pharmacies[(int)$shift->pharmacy_id]];
            }
        }

        return $rows;
    }

}
