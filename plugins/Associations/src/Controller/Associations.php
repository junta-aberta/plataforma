<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Associations\Controller;

use App\Controller\App;
use App\Core\Content\OpenGraph;
use App\Core\Tenancy\TenantContext;
use Associations\Model\Table\Associations as AssociationsTable;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Associations and institutions: the public list (/associacoes), a card for
 * each one (the logo, the kind, what it does, the contacts, the seat with the
 * directions) with the filter by kind (?tipo=) and the map of the freguesia
 * with the seats that have a point; and the page of one with a longer text
 * (/associacoes/<slug>).
 */
class Associations extends App {

/**
 * Associations per page of the list.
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
 * The published associations, in the junta's order, and the map with the
 * seats that have a point.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Associações e instituições');
        $table = TableRegistry::get('Associations.Associations');
        $kind = AssociationsTable::kindBySlug((string)$this->request->query('tipo'));
        $query = $table->find('published');
        $mapQuery = $table->find('published');
        if ($kind !== null) {
            $query->andWhere(['Associations.kind' => $kind]);
            $mapQuery->andWhere(['Associations.kind' => $kind]);
        }
        $associations = $this->_paginatePublic($query, self::PER_PAGE);
        $points = [];
        foreach ($mapQuery->andWhere(['Associations.latitude IS NOT' => null, 'Associations.longitude IS NOT' => null])->toArray() as $association) {
            $points[] = ['point' => $association->point(), 'title' => (string)$association->name, 'label' => $association->kindLabel(), 'url' => $association->url()];
        }
        if ($points !== []) {
            $this->_streetMap(null, $points);
        }
        $pagination = $this->_pagination('Associations');
        $pagination['query'] = $kind === null ? '' : http_build_query(['tipo' => AssociationsTable::KINDS[$kind]['slug']]);
        $this->set([
            'associations' => $associations,
            'kinds' => $table->publishedKinds(),
            'kind' => $kind,
            'pagination' => $pagination,
        ]);
    }

/**
 * A published association with its own page (a longer text).
 *
 * @param string|null $slug Slug.
 * @return void
 * @throws \NotFoundException Unknown, hidden or without its own page.
 */
    public function view($slug = null): void {
        $association = TableRegistry::get('Associations.Associations')->find('published')
            ->andWhere(['Associations.slug' => (string)$slug])
            ->first();
        if ($association === null || !$association->hasPage()) {
            throw new NotFoundException('Associação não encontrada.');
        }
        $this->_title((string)$association->name);
        $this->_openGraph([
            'title' => (string)$association->name,
            'description' => mb_strimwidth($association->excerpt() !== '' ? $association->excerpt() : $association->kindLabel(), 0, 300, '…'),
            'image' => OpenGraph::photo($association->cover(), (string)$association->name),
        ]);
        if ($association->hasPoint()) {
            $this->_streetMap($association->point());
        }
        $this->set([
            'association' => $association,
            'share_url' => 'https://' . TenantContext::current()->domain . $association->url(),
        ]);
    }

}
