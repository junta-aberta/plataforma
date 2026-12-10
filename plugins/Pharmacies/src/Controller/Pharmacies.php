<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Controller;

use App\Controller\App;
use Pharmacies\Service\DutyPharmacies;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Pharmacies on duty (/farmacias): today's, the next days' and the
 * pharmacies of the area, from the schedule entered by the junta.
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
        $this->set([
            'today' => $duty->today(),
            'upcoming' => $duty->upcoming((int)Configure::read('Pharmacies.upcomingDays')),
            'pharmacies' => array_values(TableRegistry::get('Pharmacies.Pharmacies')->byId()),
            'source' => $duty->source(),
            'help_line' => (array)Configure::read('Pharmacies.helpLine'),
        ]);
    }

}
