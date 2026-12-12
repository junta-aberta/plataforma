<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Places\Controller;

use App\Controller\App;
use App\Core\Content\OpenGraph;
use App\Core\Files\FileStorage;
use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\TenantContext;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;
use Places\Model\Table\Places as PlacesTable;

/**
 * Places of interest: the public page of the places (/locais), with the map of
 * the freguesia with all of them and the filter by category (?categoria=), and
 * the page of each place (/locais/<slug>): the text, the photos, the point on
 * the map with the directions, how to visit it, what there is on the spot,
 * the contacts and the links to share it.
 */
class Places extends App {

/**
 * Places per page of the list.
 *
 * @var int
 */
    private const PER_PAGE = 24;

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'view']);

        return $result;
    }

/**
 * The published places, in the junta's order, and the map with them.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Locais de interesse');
        $table = TableRegistry::get('Places.Places');
        $category = PlacesTable::categoryBySlug((string)$this->request->query('categoria'));
        $query = $table->find('published');
        $mapQuery = $table->find('published');
        if ($category !== null) {
            $query->andWhere(['Places.category' => $category]);
            $mapQuery->andWhere(['Places.category' => $category]);
        }
        $places = $this->_paginatePublic($query, self::PER_PAGE);
        $points = [];
        foreach ($mapQuery->andWhere(['Places.latitude IS NOT' => null, 'Places.longitude IS NOT' => null])->toArray() as $place) {
            $points[] = ['point' => $place->point(), 'title' => (string)$place->name, 'label' => $place->categoryLabel(), 'url' => $place->url()];
        }
        if ($points !== []) {
            $this->_streetMap(null, $points);
        }
        $pagination = $this->_pagination('Places');
        $pagination['query'] = $category === null ? '' : http_build_query(['categoria' => PlacesTable::CATEGORIES[$category]['slug']]);
        $this->set([
            'places' => $places,
            'categories' => $table->publishedCategories(),
            'category' => $category,
            'pagination' => $pagination,
            'map_count' => count($points),
        ]);
    }

/**
 * A published place.
 *
 * @param string|null $slug Slug.
 * @return void
 * @throws \NotFoundException Unknown or hidden.
 */
    public function view($slug = null): void {
        $table = TableRegistry::get('Places.Places');
        $place = $table->find('published')->andWhere(['Places.slug' => (string)$slug])->first();
        if ($place === null) {
            throw new NotFoundException('Local não encontrado.');
        }
        $this->_title((string)$place->name);
        $this->_openGraph([
            'type' => 'article',
            'title' => (string)$place->name,
            'description' => mb_strimwidth($place->excerpt() !== '' ? $place->excerpt() : $place->categoryLabel(), 0, 300, '…'),
            'image' => OpenGraph::photo($place->cover(), (string)$place->name),
        ]);
        if ($place->hasPoint()) {
            $this->_streetMap($place->point());
        }
        $others = $table->find('published')
            ->andWhere(['Places.category' => (string)$place->category, 'Places.id !=' => (int)$place->id])
            ->limit(4)->toArray();
        $this->set([
            'place' => $place,
            'others' => $others,
            'share_url' => 'https://' . TenantContext::current()->domain . $place->url(),
            'json_ld' => $this->_jsonLd($place),
        ]);
    }

/**
 * The place for the search engines (schema.org TouristAttraction): the name,
 * the text, the address, the point, the photo and the page.
 *
 * @param \Nata\ORM\Entity $place Place.
 * @return string JSON-LD.
 */
    private function _jsonLd(Entity $place): string {
        $domain = 'https://' . TenantContext::current()->domain;
        $cover = $place->cover();

        return OpeningHours::jsonLd([
            '@type' => 'TouristAttraction',
            'name' => (string)$place->name,
            'description' => $place->excerpt(),
            'url' => $domain . $place->url(),
            'image' => $cover !== null ? FileStorage::absoluteUrl((string)$cover->path, $domain) : null,
            'address' => (string)$place->address !== '' ? ['@type' => 'PostalAddress', 'streetAddress' => (string)$place->address, 'addressLocality' => (string)TenantContext::current()->name, 'addressCountry' => 'PT'] : null,
            'geo' => $place->hasPoint() ? ['@type' => 'GeoCoordinates', 'latitude' => (float)$place->latitude, 'longitude' => (float)$place->longitude] : null,
            'telephone' => $place->phone,
        ]);
    }

}
