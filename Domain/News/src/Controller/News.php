<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Controller;

use App\Controller\App;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * News: public pages. The list has the published news (?categoria=<slug>
 * filters by one of the tenant's categories); a news item opens by its address
 * when it is published or private (only by its link).
 */
class News extends App {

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
 * Published news, newest first, 10 per page; optionally of one category.
 *
 * @return void
 * @throws \NotFoundException Unknown category.
 */
    public function index(): void {
        $categories = TableRegistry::get('News.NewsCategories')->find('ordered')->toArray();
        $query = TableRegistry::get('News.NewsItems')->find('published');
        $current = null;
        $slug = (string)$this->request->query('categoria');
        if ($slug !== '') {
            foreach ($categories as $category) {
                if ($category->slug === $slug) {
                    $current = $category;
                }
            }
            if ($current === null) {
                throw new NotFoundException('Categoria não encontrada.');
            }
            $query->andWhere(['NewsItems.category_id' => (int)$current->id]);
        }

        $this->_title($current === null ? 'Notícias' : 'Notícias: ' . $current->name);
        $items = $this->_paginatePublic($query);
        if ($current !== null) {
            $pagination = $this->_pagination('NewsItems');
            $pagination['query'] = http_build_query(['categoria' => $current->slug]);
            $this->set('pagination', $pagination);
        }
        $this->set([
            'items' => $items,
            'categories' => $categories,
            'category_names' => $this->_categoryNames($categories),
            'current_category' => $current,
        ]);
    }

/**
 * A published news item, or a private one (by its link).
 *
 * @param string|null $slug Slug.
 * @return void
 * @throws \NotFoundException Unknown, not out yet or in the trash.
 */
    public function view($slug = null): void {
        $item = TableRegistry::get('News.NewsItems')->find('viewable')
            ->andWhere(['NewsItems.slug' => (string)$slug])
            ->first();
        if ($item === null) {
            throw new NotFoundException('Notícia não encontrada.');
        }
        if ($item->status === 'private') {
            $this->response->header('X-Robots-Tag', 'noindex');
        }
        $category = $item->category_id ? TableRegistry::get('News.NewsCategories')->find()->andWhere(['NewsCategories.id' => (int)$item->category_id])->first() : null;

        $this->_title((string)$item->title);
        $this->set([
            'item' => $item,
            'category' => $category,
            'preview' => false,
            'description' => (string)$item->summary,
        ]);
    }

/**
 * Id => name of the categories.
 *
 * @param array $categories Categories.
 * @return array<int, string>
 */
    private function _categoryNames(array $categories): array {
        $names = [];
        foreach ($categories as $category) {
            $names[(int)$category->id] = (string)$category->name;
        }

        return $names;
    }

}
