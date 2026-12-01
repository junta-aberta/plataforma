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
 * News: public pages.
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
 * Published news, newest first, 10 per page.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Notícias');
        $this->set('items', $this->_paginatePublic(TableRegistry::get('News.NewsItems')->find('published')));
    }

/**
 * A published news item.
 *
 * @param string|null $slug Slug.
 * @return void
 * @throws \NotFoundException Unknown or not yet published.
 */
    public function view($slug = null): void {
        $item = TableRegistry::get('News.NewsItems')->find('published')
            ->andWhere(['NewsItems.slug' => (string)$slug])
            ->first();
        if ($item === null) {
            throw new NotFoundException('Notícia não encontrada.');
        }

        $this->_title((string)$item->title);
        $this->set([
            'item' => $item,
            'description' => (string)$item->summary,
        ]);
    }

}
