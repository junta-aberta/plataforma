<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Streets\StreetMap;
use Nata\ORM\TableRegistry;

/**
 * Streets of the freguesia (/ruas, /ruas?q=…): the official list with the
 * postal codes, by initial. And, for the map of the forms (the issue form),
 * the street nearest to a point (/mapa/rua).
 */
class Streets extends App {

/**
 * Public actions.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'nearest']);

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

/**
 * The street nearest to a point of the map (?lat=…&lng=…), as JSON:
 * {"street": "Rua …" or null, "inside": whether the point is inside the
 * freguesia (null without a map)}. Computed from the freguesia's own street
 * lines (App\Core\Streets\StreetMap): nothing is asked to third parties.
 *
 * @return \Nata\Http\Response
 */
    public function nearest() {
        $this->autoRender = false;
        $latitude = filter_var($this->request->query('lat'), FILTER_VALIDATE_FLOAT);
        $longitude = filter_var($this->request->query('lng'), FILTER_VALIDATE_FLOAT);
        $answer = ['street' => null, 'inside' => null];
        if ($latitude !== false && $longitude !== false && abs($latitude) <= 90 && abs($longitude) <= 180) {
            $answer = [
                'street' => StreetMap::nearestStreet($latitude, $longitude),
                'inside' => StreetMap::contains($latitude, $longitude),
            ];
        }
        $this->response->type('json');
        $this->response->header(['Cache-Control' => 'public, max-age=3600', 'X-Robots-Tag' => 'noindex']);
        $this->response->body((string)json_encode($answer, JSON_UNESCAPED_UNICODE));

        return $this->response;
    }

}
