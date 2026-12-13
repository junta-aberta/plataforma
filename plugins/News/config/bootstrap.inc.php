<?php
/**
 * News module: bootstrap.
 *
 * Here the module registers what it needs in the core: its entry in the
 * public menu (the same path as its index route), its place in the management
 * area (menu, shortcut, "Precisa da sua atenção"), its section of the home
 * page, the news shown large at the top of the highlights, the search, the
 * emptying of the trash and the posts on the freguesia's Facebook page.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Auth\Roles;
use App\Core\Content\RecentContent;
use App\Core\Content\RichText;
use App\Core\Home\FeaturedContent;
use App\Core\Home\HomeSections;
use App\Core\Inbox\Inbox;
use App\Core\Navigation\PublicMenu;
use App\Core\Retention\RetentionJobs;
use App\Core\Scheduler\ScheduledJobs;
use App\Core\Search\SearchProviders;
use App\Core\Social\FacebookPage;
use News\Model\Entity\NewsItem;
use News\Model\Table\NewsItems;
use News\NewsFacebook;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('News', [
        // Days a news item stays in the trash before it is deleted, with its
        // photos.
        'trashDays' => 30,
        // Seconds between the automatic saves of a draft in the editor.
        'autosaveSeconds' => 30,
        // Hours after its publication a scheduled news item marked «Publicar
        // também no Facebook» is still posted by the job news.facebook (e.g.
        // after the page is connected again); an older one waits for the
        // editor.
        'facebookCatchUpHours' => 24,
    ]);

    PublicMenu::add('news', 'news', 10, 'Notícias', '/noticias');
    Configure::write('Features.adminUrls.news', '/gestao/noticias');
    Configure::write('Features.adminGroups.news', 'content');
    Configure::write('Features.adminShortcuts.news', ['label' => 'Nova notícia', 'url' => '/gestao/noticias/nova']);

    // Home page: the latest news beside the «Destaque», without the one in it.
    HomeSections::register('news', 'news', HomeSections::SLOT_NEWS, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function (array $context = []): ?array {
        $query = TableRegistry::get('News.NewsItems')->find('published')->limit(3);
        $key = (string)($context['featured']['key'] ?? '');
        if (str_starts_with($key, 'news:')) {
            $query->andWhere(['NewsItems.id !=' => (int)substr($key, 5)]);
        }
        $items = $query->toArray();

        return $items === [] ? null : ['items' => $items];
    });

/**
 * The «Destaque» of the home page, when no highlight is active: the news item
 * marked «Destacar na página inicial», else the latest one.
 */
    $newsEntry = function (?NewsItem $item): ?array {
        if ($item === null) {
            return null;
        }
        $category = $item->category_id ? TableRegistry::get('News.NewsCategories')->find()->andWhere(['NewsCategories.id' => (int)$item->category_id])->first() : null;

        return [
            'title' => (string)$item->title,
            'url' => '/noticias/' . $item->slug,
            'label' => $category ? (string)$category->name : 'Notícia',
            'subtitle' => (string)$item->summary,
            'date' => $item->published_at,
            'row' => $item,
            'key' => 'news:' . $item->id,
        ];
    };
    FeaturedContent::register('news', 'news', 20, fn (): ?array => $newsEntry(TableRegistry::get('News.NewsItems')->featured()));
    FeaturedContent::register('news.latest', 'news', 30, fn (): ?array => $newsEntry(TableRegistry::get('News.NewsItems')->find('published')->first()));
    unset($newsEntry);


/**
 * "Precisa da sua atenção": the news waiting for review (only the executivo
 * and the junta admin publish: for them, «Rever» is the main action).
 */
    Attention::register('news.pending', 'news', 25, function (int $userId): array {
        $query = TableRegistry::get('News.NewsItems')->find()
            ->where(['NewsItems.status' => NewsItems::STATUS_PENDING, 'NewsItems.trashed_at IS' => null])
            ->order(['NewsItems.updated' => 'ASC', 'NewsItems.id' => 'ASC']);
        $publishes = array_intersect([Roles::EXECUTIVO, Roles::JUNTA_ADMIN], Roles::forUser($userId)) !== [];
        $names = Inbox::assignees();
        $rows = [];
        foreach ((clone $query)->limit(3)->toArray() as $item) {
            $url = '/gestao/noticias/' . $item->id . '/editar';
            $rows[] = Attention::row('review', 'news', 'Notícia para rever', (string)$item->title, $url, 'Enviada ' . Attention::age($item->updated), $names[(int)$item->author_id] ?? null, [['label' => $publishes ? 'Rever' : 'Ver', 'url' => $url, 'primary' => $publishes, 'sr' => ': «' . $item->title . '»']]);
        }
        $count = $query->count();
        if ($count > 3) {
            $rows[] = Attention::more('review', $count - 3, sprintf('e mais %d %s', $count - 3, $count - 3 === 1 ? 'notícia para rever' : 'notícias para rever'), '/gestao/noticias?estado=pendentes');
        }

        return $rows;
    });

/**
 * "Precisa da sua atenção": the Facebook page stopped accepting the posts (the
 * news marked are not posted until it is connected again; only the junta
 * admin connects it).
 */
    Attention::register('news.facebook', 'news', 20, function (int $userId): array {
        $page = FacebookPage::current();
        if ($page === null || $page->invalid_at === null) {
            return [];
        }
        $isAdmin = in_array(Roles::JUNTA_ADMIN, Roles::forUser($userId), true);

        return [Attention::row('later', 'warning', 'Facebook', sprintf('A página «%s» deixou de aceitar as notícias', $page->page_name), '/gestao/facebook', 'Desde ' . Attention::age($page->invalid_at), $isAdmin ? null : 'O administrador da junta liga-a de novo', $isAdmin ? [['label' => 'Ligar de novo', 'url' => '/gestao/facebook', 'primary' => true]] : [])];
    });

/**
 * The news marked «Publicar também no Facebook» whose time came (scheduled):
 * posted on the page (scheduled_run, every 5 minutes).
 */
    ScheduledJobs::register('news.facebook', 'news', fn (): ?string => NewsFacebook::publishDue());

/**
 * The trash is emptied: news in it for more than News.trashDays are deleted,
 * with their photos.
 */
    RetentionJobs::register('news.trash', fn (): int => TableRegistry::get('News.NewsItems')->purgeTrash((int)Configure::read('News.trashDays')));

/**
 * Search: the published news (title, summary and text).
 */
    SearchProviders::register('noticias', 'Notícias', 'news', function (array $words, int $limit): array {
        $results = [];
        $items = TableRegistry::get('News.NewsItems')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['NewsItems.title', 'NewsItems.summary', 'NewsItems.body']))
            ->limit($limit)->toArray();
        foreach ($items as $item) {
            $results[] = ['title' => (string)$item->title, 'url' => '/noticias/' . $item->slug, 'excerpt' => SearchProviders::excerpt($item->summary ?: RichText::toPlainText($item->body)), 'date' => $item->published_at];
        }

        return $results;
    });

/**
 * The weekly newsletter («O que aconteceu»): the news published since its
 * last edition.
 */
    RecentContent::register('news', 'news', 10, 'Notícias', function (DateTimeImmutable $since, int $limit): array {
        $items = [];
        $news = TableRegistry::get('News.NewsItems')->find('published')
            ->andWhere(['NewsItems.published_at >' => $since->format('Y-m-d H:i:s')])
            ->limit($limit)->toArray();
        foreach ($news as $item) {
            $items[] = ['title' => (string)$item->title, 'url' => '/noticias/' . $item->slug, 'date' => $item->published_at, 'summary' => (string)($item->summary ?: mb_strimwidth(RichText::toPlainText((string)$item->body), 0, 200, '…'))];
        }

        return $items;
    });
