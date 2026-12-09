<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Cemetery\Controller;

use App\Controller\App;
use App\Core\Hours\OpeningHours;
use App\Core\Http\SubmissionLimit;
use App\Core\Search\SearchProviders;
use Cemetery\Model\Table\Cemeteries as CemeteriesTable;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Cemetery: the public page (/cemiterio). The cemeteries of the freguesia
 * with their opening hours and information, and, in the cemeteries that allow
 * it, the search for where a person is buried (name, years of birth and
 * death, plot; never the holders of the concessions). The search is limited
 * per IP, so the list of the buried cannot be copied in bulk.
 */
class Cemetery extends App {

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
 * The cemeteries and the search.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Cemitério');
        $cemeteries = TableRegistry::get('Cemetery.Cemeteries')->find('published')->toArray();
        $searchable = [];
        foreach ($cemeteries as $cemetery) {
            if ($cemetery->search_enabled) {
                $searchable[(int)$cemetery->id] = (string)$cemetery->name;
            }
        }

        $query = trim(mb_substr((string)$this->request->query('nome'), 0, 100));
        $results = null;
        $limited = false;
        if ($query !== '' && $searchable !== []) {
            $limits = (array)Configure::read('Cemetery.searchLimitPerIp');
            if ((new SubmissionLimit())->attempt('cemetery.search', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
                $results = $this->_search($query, $searchable);
            } else {
                $limited = true;
            }
        }

        $this->set([
            'cemeteries' => $cemeteries,
            'cemetery_hours' => array_combine(array_map(fn ($cemetery): int => (int)$cemetery->id, $cemeteries), array_map(fn ($cemetery): array => CemeteriesTable::openingHours($cemetery)->display(), $cemeteries)),
            'cemetery_json_ld' => array_values(array_filter(array_map(fn ($cemetery): ?string => $this->_jsonLd($cemetery), $cemeteries))),
            'searchable' => $searchable !== [],
            'query' => $query,
            'results' => $results,
            'limited' => $limited,
        ]);
    }

/**
 * A cemetery as schema.org structured data (Cemetery: name, address and
 * opening hours), for search engines; null when it has no opening hours.
 *
 * @param object $cemetery Cemetery.
 * @return string|null JSON-LD.
 */
    protected function _jsonLd(object $cemetery): ?string {
        $hours = CemeteriesTable::openingHours($cemetery)->schemaOrg();
        if ($hours === []) {
            return null;
        }
        $address = (string)$cemetery->address !== '' ? ['@type' => 'PostalAddress', 'streetAddress' => (string)$cemetery->address, 'addressCountry' => 'PT'] : null;

        return OpeningHours::jsonLd(['@type' => 'Cemetery', 'name' => (string)$cemetery->name, 'address' => $address] + $hours);
    }

/**
 * People still buried in the searchable cemeteries whose name has every
 * word typed (at least 3 letters in all), at most Cemetery.searchResults.
 *
 * @param string $query Name typed.
 * @param array<int, string> $searchable Cemeteries that allow the search: id => name.
 * @return array<int, array{name: string, years: string, cemetery: string, plot: string}>
 */
    private function _search(string $query, array $searchable): array {
        $words = SearchProviders::words($query);
        if ($words === [] || mb_strlen(implode('', $words)) < 3) {
            return [];
        }
        $plots = [];
        foreach (TableRegistry::get('Cemetery.CemeteryPlots')->find()->where(['CemeteryPlots.cemetery_id IN' => array_keys($searchable)])->toArray() as $plot) {
            $plots[(int)$plot->id] = $plot;
        }
        $burials = TableRegistry::get('Cemetery.CemeteryBurials')->find('stillBuried', ['plot_ids' => array_keys($plots)])
            ->andWhere(SearchProviders::conditions($words, ['CemeteryBurials.deceased_name']))
            ->limit((int)Configure::read('Cemetery.searchResults'))
            ->toArray();

        $results = [];
        foreach ($burials as $burial) {
            $plot = $plots[(int)$burial->plot_id];
            $results[] = [
                'name' => (string)$burial->deceased_name,
                'years' => $burial->lifeYears(),
                'cemetery' => $searchable[(int)$plot->cemetery_id],
                'plot' => $plot->label(),
            ];
        }

        return $results;
    }

}
