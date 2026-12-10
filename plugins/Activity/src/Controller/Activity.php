<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Activity\Controller;

use Activity\Model\Table\ActivityEntries;
use App\Controller\App;
use App\Core\Content\OpenGraph;
use App\Core\Tenancy\TenantContext;
use App\View\Helper\Content;
use DateTimeImmutable;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Activity of the junta: the public page of the work done (/atividade), the
 * latest first, under the heading of its month, filtered by category
 * (?categoria=obras) and by month (?mes=AAAA-MM), and the page of each piece
 * of work, with the links to share it.
 */
class Activity extends App {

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
 * The work done, 12 per page, grouped by month.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Atividade da junta');
        $table = TableRegistry::get('Activity.ActivityEntries');
        $category = ActivityEntries::categoryBySlug((string)$this->request->query('categoria'));
        $month = (string)$this->request->query('mes');
        $months = $table->publishedMonths();
        if (!isset($months[$month])) {
            $month = '';
        }
        $query = $table->find('published');
        if ($category !== null) {
            $query->andWhere(['ActivityEntries.category' => $category]);
        }
        if ($month !== '') {
            $first = new DateTimeImmutable($month . '-01');
            $query->andWhere(['ActivityEntries.done_on >=' => $first->format('Y-m-d'), 'ActivityEntries.done_on <' => $first->modify('+1 month')->format('Y-m-d')]);
        }
        $entries = $this->_paginatePublic($query);
        $groups = [];
        foreach ($entries as $entry) {
            $groups[$entry->month()]['label'] = ActivityEntries::monthLabel($entry->month());
            $groups[$entry->month()]['entries'][] = $entry;
        }
        $filters = array_filter(['categoria' => $category === null ? '' : ActivityEntries::CATEGORIES[$category]['slug'], 'mes' => $month]);
        $pagination = $this->_pagination('ActivityEntries');
        $pagination['query'] = http_build_query($filters);
        $this->set([
            'groups' => $groups,
            'categories' => ActivityEntries::CATEGORIES,
            'category' => $category,
            'months' => $months,
            'month' => $month,
            'filters' => $filters,
            'pagination' => $pagination,
        ]);
    }

/**
 * A published piece of work, with its photo and the links to share it.
 *
 * @param string|null $id Id.
 * @return void
 * @throws \NotFoundException Unknown, hidden or of a day still to come.
 */
    public function view($id = null): void {
        $entry = TableRegistry::get('Activity.ActivityEntries')->find('published')->andWhere(['ActivityEntries.id' => (int)$id])->first();
        if ($entry === null) {
            throw new NotFoundException('Trabalho não encontrado.');
        }
        $this->_title($entry->title);
        $description = $entry->excerpt() !== '' ? $entry->excerpt() : sprintf('%s, %s.', $entry->categoryLabel(), Content::format($entry->done_on, 'date'));
        $this->_openGraph([
            'type' => 'article',
            'title' => $entry->title,
            'description' => mb_strimwidth($description, 0, 300, '…'),
            'image' => OpenGraph::image($entry->image_path, $entry->image_width ? (int)$entry->image_width : null, $entry->image_height ? (int)$entry->image_height : null, (string)($entry->image_alt ?: $entry->title)),
        ]);
        $this->set([
            'entry' => $entry,
            'share_url' => 'https://' . TenantContext::current()->domain . '/atividade/' . $entry->id,
        ]);
    }

}
