<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Highlights\Controller;

use App\Controller\App;
use Nata\ORM\TableRegistry;

/**
 * Every highlight on the site (/destaques), in the junta's order, linked from
 * the «Destaque» place of the home page («Mais destaques (N)»), which shows
 * only the first.
 */
class Highlights extends App {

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
 * The highlights on the site, in order.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Destaques');
        $this->set('highlights', TableRegistry::get('Highlights.Highlights')->find('published')->toArray());
    }

}
