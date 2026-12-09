<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace News\Controller;

use App\Controller\App;
use App\Core\Content\OpenGraph;
use App\Core\Home\UpcomingDays;
use App\Core\Tenancy\TenantContext;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\ORM\TableRegistry;
use News\NewsFeed;
use NotFoundException;

/**
 * News: public pages. The list has the published news (?categoria=<slug>
 * filters by one of the tenant's categories); a news item opens by its address
 * when it is published or private (only by its link).
 */
class News extends App {

/**
 * News items in the RSS feed.
 *
 * @var int
 */
    public const FEED_ITEMS = 20;

/**
 * Other news items in the side column of a news item.
 *
 * @var int
 */
    public const ASIDE_NEWS = 4;

/**
 * Items of «Próximos dias na freguesia» in the side column.
 *
 * @var int
 */
    public const ASIDE_UPCOMING = 3;

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'view', 'feed']);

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
            'aside_upcoming' => UpcomingDays::forCurrentTenant(self::ASIDE_UPCOMING),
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
            'other_news' => TableRegistry::get('News.NewsItems')->find('published')
                ->andWhere(['NewsItems.id !=' => (int)$item->id])
                ->limit(self::ASIDE_NEWS)
                ->toArray(),
            'aside_upcoming' => UpcomingDays::forCurrentTenant(self::ASIDE_UPCOMING),
            'share_url' => $item->status === 'published' ? 'https://' . TenantContext::current()->domain . '/noticias/' . $item->slug : null,
        ]);
        $this->_openGraph([
            'type' => 'article',
            'image' => OpenGraph::image($item->image_path, $item->image_width ? (int)$item->image_width : null, $item->image_height ? (int)$item->image_height : null, (string)($item->image_alt ?: $item->title)),
            // Stored in UTC.
            'published_time' => $item->published_at instanceof DateTimeInterface ? $item->published_at : ($item->published_at ? new DateTimeImmutable((string)$item->published_at, new DateTimeZone('UTC')) : null),
        ]);
    }

/**
 * RSS 2.0 feed of the latest published news (/noticias.rss): title, address,
 * date, summary (or the start of the text), category and image. Feed readers
 * and services such as Make, Zapier, IFTTT or Buffer use it, for example to
 * post each new item on the freguesia's Facebook page.
 *
 * @return \Nata\Http\Response
 */
    public function feed() {
        $this->autoRender = false;
        $tenant = TenantContext::current();
        $items = TableRegistry::get('News.NewsItems')->find('published')->limit(self::FEED_ITEMS)->toArray();
        $categories = $this->_categoryNames(TableRegistry::get('News.NewsCategories')->find('ordered')->toArray());

        $this->response->type('application/rss+xml');
        $this->response->charset('UTF-8');
        $this->response->header('Cache-Control', 'public, max-age=900');
        $this->response->body(NewsFeed::xml($tenant, $items, $categories));

        return $this->response;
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
