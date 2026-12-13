<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Personalities\Controller;

use App\Controller\App;
use App\Core\Content\OpenGraph;
use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\TenantContext;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;
use Personalities\Model\Table\Personalities as PersonalitiesTable;

/**
 * Personalities: the public list (/personalidades), a card for each one (the
 * photo, the area, the name, the years, who they were) with the filter by
 * area (?tipo=), and the page of one with a biography
 * (/personalidades/<slug>).
 */
class Personalities extends App {

/**
 * Personalities per page of the list.
 *
 * @var int
 */
    private const PER_PAGE = 30;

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
 * The published personalities, in the junta's order.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Personalidades');
        $table = TableRegistry::get('Personalities.Personalities');
        $kind = PersonalitiesTable::kindBySlug((string)$this->request->query('tipo'));
        $query = $table->find('published');
        if ($kind !== null) {
            $query->andWhere(['Personalities.kind' => $kind]);
        }
        $people = $this->_paginatePublic($query, self::PER_PAGE);
        $pagination = $this->_pagination('Personalities');
        $pagination['query'] = $kind === null ? '' : http_build_query(['tipo' => PersonalitiesTable::KINDS[$kind]['slug']]);
        $this->set([
            'people' => $people,
            'kinds' => $table->publishedKinds(),
            'kind' => $kind,
            'pagination' => $pagination,
        ]);
    }

/**
 * A published personality with a biography.
 *
 * @param string|null $slug Slug.
 * @return void
 * @throws \NotFoundException Unknown, hidden or without a biography.
 */
    public function view($slug = null): void {
        $table = TableRegistry::get('Personalities.Personalities');
        $person = $table->find('published')->andWhere(['Personalities.slug' => (string)$slug])->first();
        if ($person === null || !$person->hasPage()) {
            throw new NotFoundException('Personalidade não encontrada.');
        }
        $this->_title((string)$person->name);
        $this->_openGraph([
            'type' => 'article',
            'title' => (string)$person->name,
            'description' => mb_strimwidth($person->excerpt() !== '' ? $person->excerpt() : $person->kindLabel(), 0, 300, '…'),
            'image' => OpenGraph::photo($person->cover(), (string)$person->name),
        ]);
        $others = $table->find('published')
            ->andWhere(['Personalities.kind' => (string)$person->kind, 'Personalities.id !=' => (int)$person->id])
            ->limit(4)->toArray();
        $this->set([
            'person' => $person,
            'others' => $others,
            'share_url' => 'https://' . TenantContext::current()->domain . $person->url(),
            'json_ld' => $this->_jsonLd($person),
        ]);
    }

/**
 * The person for the search engines (schema.org Person): the name, who they
 * were, the years and the page.
 *
 * @param \Nata\ORM\Entity $person Personality.
 * @return string JSON-LD.
 */
    private function _jsonLd(Entity $person): string {
        return OpeningHours::jsonLd([
            '@type' => 'Person',
            'name' => (string)$person->name,
            'description' => $person->excerpt(),
            'url' => 'https://' . TenantContext::current()->domain . $person->url(),
            'birthDate' => $person->born_year !== null ? (string)$person->born_year : null,
            'deathDate' => $person->died_year !== null ? (string)$person->died_year : null,
        ]);
    }

}
