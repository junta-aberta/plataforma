<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use Nata\ORM\TableRegistry;

/**
 * Streets of the freguesia (/ruas, /ruas?q=…): the official list with the
 * postal codes, by initial.
 */
class Streets extends App {

/**
 * Public action.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index']);

        return $result;
    }

/**
 * The streets, grouped by initial; a search filters them by name, postal code
 * or place.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Ruas da freguesia');
        $text = trim(mb_substr((string)$this->request->query('q'), 0, 100));
        $needle = mb_strtolower($text);
        $groups = [];
        $total = 0;
        foreach (TableRegistry::get('Streets.Streets')->alphabetical() as $street) {
            $haystack = mb_strtolower($street->name . ' ' . $street->postal_code . ' ' . $street->locality);
            if ($needle !== '' && !str_contains($haystack, $needle)) {
                continue;
            }
            $groups[$street->initial()][] = $street;
            $total++;
        }
        ksort($groups);

        $this->set(['groups' => $groups, 'total' => $total, 'search_text' => $text]);
    }

}
