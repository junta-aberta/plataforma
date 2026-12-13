<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Controller;

use App\Controller\App;
use App\Core\Features\Features;
use App\Core\Streets\StreetMap;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Pharmacies\Service\DutyPharmacies;

/**
 * Pharmacies on duty (/farmacias): the one on duty now (by the window of its
 * shift), the next shifts and the pharmacies of the freguesia with their
 * state, from the concelho's schedule entered by the junta.
 */
class Pharmacies extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index']);

        return $result;
    }

/**
 * The page.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Farmácia de serviço');
        $duty = new DutyPharmacies();
        $current = $duty->current();
        $onDuty = null;
        if ($current !== []) {
            $pharmacy = $current[0]['pharmacy'];
            $onDuty = [
                'pharmacy' => $pharmacy,
                'state' => $duty->state($pharmacy, $current[0]['shift']),
                'where' => $duty->where($pharmacy),
                'sentence' => $duty->shiftSentence($current[0]['shift'], $pharmacy),
                'map' => $this->_showsOnMap($pharmacy),
            ];
            if ($onDuty['map']) {
                $point = (array)$pharmacy->point();
                $this->_streetMap([$point[1], $point[0]]);
            }
        }
        $ahead = [];
        foreach ($duty->ahead((int)Configure::read('Pharmacies.upcomingShifts')) as $row) {
            $ahead[] = $row + [
                'days' => DutyPharmacies::daysWords($row['starts'], $row['ends']),
                'where' => $row['pharmacy']->inFreguesia() ? $duty->where($row['pharmacy']) : trim((string)$row['pharmacy']->freguesia) . ($duty->distance($row['pharmacy']) === null ? '' : ', ' . DutyPharmacies::distanceWords((int)$duty->distance($row['pharmacy']))),
            ];
        }
        $config = Features::config('pharmacies');
        $advice = trim((string)($config['night_advice'] ?? ''));
        $updatedOn = $duty->updatedOn();
        $this->set([
            'on_duty' => $onDuty,
            'outside' => $onDuty !== null && !$onDuty['pharmacy']->inFreguesia(),
            'freguesia_name' => DutyPharmacies::freguesiaName(),
            'ahead' => $ahead,
            'weekly' => $ahead !== [] && count(array_filter($ahead, fn (array $row) => abs($row['ends']->getTimestamp() - $row['starts']->getTimestamp() - 7 * 86400) <= 5400)) === count($ahead),
            'pharmacies' => $duty->ofFreguesia(),
            'source' => $duty->source(),
            'updated_on' => $updatedOn === null ? null : DutyPharmacies::dateWords($updatedOn),
            'night_advice' => $advice !== '' ? $advice : (string)Configure::read('Pharmacies.nightAdvice'),
            'help_line' => (array)Configure::read('Pharmacies.helpLine'),
        ]);
    }

/**
 * Whether a pharmacy can be shown on the freguesia's map: it has a point
 * inside the area of the map (a pharmacy of another freguesia may be out of
 * it).
 *
 * @param \Nata\ORM\Entity $pharmacy Pharmacy.
 * @return bool
 */
    private function _showsOnMap(Entity $pharmacy): bool {
        $point = $pharmacy->point();
        $map = StreetMap::pageConfig();
        if ($point === null || $map === null) {
            return false;
        }
        [$west, $south, $east, $north] = $map['bounds'];

        return $point[0] >= $south && $point[0] <= $north && $point[1] >= $west && $point[1] <= $east;
    }

}
