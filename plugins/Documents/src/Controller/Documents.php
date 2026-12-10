<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Documents\Controller;

use App\Controller\App;
use App\Core\Content\Minutes;
use App\View\Helper\Content;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Documents: public list, by category and year (/documentos?categoria=…&ano=…).
 * The files are downloaded through the Files controller.
 */
class Documents extends App {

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
 * Published documents, filtered by category and year, 10 per page.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Documentos');
        $table = TableRegistry::get('Documents.Documents');
        $categories = (array)Configure::read('Documents.categories');
        $years = $table->publishedYears();
        // With the meetings on, the minutes belong to their meetings: the
        // category shows them (each one in a single place), with their years.
        $meetingMinutes = Minutes::ownedMinutes();
        foreach ($meetingMinutes as $minutes) {
            $years[] = (int)Content::toDisplayTimezone($minutes['date'])?->format('Y');
        }
        $years = array_values(array_unique($years));
        rsort($years);

        $category = (string)$this->request->query('categoria');
        $category = isset($categories[$category]) ? $category : '';
        $year = (int)$this->request->query('ano');
        $year = in_array($year, $years, true) ? $year : 0;

        $query = $table->find('published');
        if ($category !== '') {
            $query->andWhere(['Documents.category' => $category]);
        }
        if ($year > 0) {
            $query->andWhere([
                'Documents.published_at >=' => $year . '-01-01 00:00:00',
                'Documents.published_at <' => ($year + 1) . '-01-01 00:00:00',
            ]);
        }
        $documents = $this->_paginatePublic($query);
        $pagination = $this->_pagination('Documents');
        $pagination['query'] = http_build_query(array_filter(['categoria' => $category, 'ano' => $year ?: null]));

        if ($category !== 'minutes') {
            $meetingMinutes = [];
        } elseif ($year > 0) {
            $meetingMinutes = array_values(array_filter($meetingMinutes, fn (array $minutes) => (int)Content::toDisplayTimezone($minutes['date'])?->format('Y') === $year));
        }

        $this->set([
            'meeting_minutes' => $meetingMinutes,
            'minutes_url' => Minutes::ownerUrl(),
            'documents' => $documents,
            'files' => $table->filesOf($documents),
            'categories' => $categories,
            'years' => $years,
            'category' => $category,
            'year' => $year,
            'pagination' => $pagination,
        ]);
    }

}
