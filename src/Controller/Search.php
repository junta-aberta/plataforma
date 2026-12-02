<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Search\SearchProviders;

/**
 * Search of the tenant's public content (/pesquisa?q=…&tipo=…), through the
 * providers the modules register (SearchProviders).
 */
class Search extends App {

/**
 * Results per type on the page of every type, and on the page of one type.
 *
 * @var array{all: int, one: int}
 */
    public const LIMITS = ['all' => 5, 'one' => 50];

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
 * The search form and its results, grouped by type.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Pesquisa');
        $this->response->header(['X-Robots-Tag' => 'noindex']);
        $text = trim(mb_substr((string)$this->request->query('q'), 0, 200));
        $types = SearchProviders::types();
        $type = (string)$this->request->query('tipo');
        $type = isset($types[$type]) ? $type : null;

        $this->set([
            'search_text' => $text,
            'types' => $types,
            'type' => $type,
            'too_short' => $text !== '' && SearchProviders::words($text) === [],
            'groups' => SearchProviders::search($text, $type, $type === null ? self::LIMITS['all'] : self::LIMITS['one']),
            'per_type' => self::LIMITS['all'],
        ]);
    }

}
