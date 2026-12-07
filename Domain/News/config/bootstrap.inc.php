<?php
/**
 * News module: bootstrap.
 *
 * Here the module registers what it needs in the core: its entry in the
 * public menu (the same path as its index route), its place in the management
 * area (menu, shortcut, "Precisa da sua atenção"), its section of the home
 * page, the news shown large at the top of the highlights, the search and the
 * emptying of the trash.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Content\RichText;
use App\Core\Home\FeaturedContent;
use App\Core\Home\HomeSections;
use App\Core\Navigation\PublicMenu;
use App\Core\Retention\RetentionJobs;
use App\Core\Search\SearchProviders;
use Domain\News\Model\Table\NewsItems;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('News', [
        // Days a news item stays in the trash before it is deleted, with its
        // image.
        'trashDays' => 30,
        // Seconds between the automatic saves of a draft in the editor.
        'autosaveSeconds' => 30,
    ]);

    PublicMenu::add('news', 'news', 10, 'Notícias', '/noticias');
    Configure::write('Features.adminUrls.news', '/gestao/noticias');
    Configure::write('Features.adminGroups.news', 'content');
    Configure::write('Features.adminShortcuts.news', ['label' => 'Nova notícia', 'url' => '/gestao/noticias/nova']);

    HomeSections::register('news', 'news', 20, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        return [
            'items' => TableRegistry::get('News.NewsItems')->find('published')->limit(4)->toArray(),
        ];
    });

/**
 * The news item marked "Destacar na página inicial": large at the top of the
 * highlights (module Highlights), while it is published.
 */
    FeaturedContent::register('news', 'news', 10, function (): ?array {
        $item = TableRegistry::get('News.NewsItems')->featured();
        if ($item === null) {
            return null;
        }
        $category = $item->category_id ? TableRegistry::get('News.NewsCategories')->find()->andWhere(['NewsCategories.id' => (int)$item->category_id])->first() : null;

        return [
            'title' => (string)$item->title,
            'url' => '/noticias/' . $item->slug,
            'label' => $category ? (string)$category->name : 'Notícia',
            'subtitle' => (string)$item->summary,
            'row' => $item,
        ];
    });

/**
 * "Precisa da sua atenção": the news waiting for review.
 */
    Attention::register('news.pending', 'news', 25, function (): ?array {
        $query = TableRegistry::get('News.NewsItems')->find()
            ->where(['NewsItems.status' => NewsItems::STATUS_PENDING, 'NewsItems.trashed_at IS' => null])
            ->order(['NewsItems.updated' => 'DESC', 'NewsItems.id' => 'DESC']);
        $count = $query->count();
        if ($count === 0) {
            return null;
        }
        $items = [];
        foreach ((clone $query)->limit(3)->toArray() as $item) {
            $items[] = ['title' => (string)$item->title, 'url' => '/gestao/noticias/' . $item->id . '/editar'];
        }

        return [
            'title' => $count === 1 ? '1 notícia à espera de revisão' : sprintf('%d notícias à espera de revisão', $count),
            'icon' => 'document',
            'url' => '/gestao/noticias?estado=pendentes',
            'link' => 'Rever notícias',
            'items' => $items,
        ];
    });

/**
 * The trash is emptied: news in it for more than News.trashDays are deleted,
 * with their images.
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
