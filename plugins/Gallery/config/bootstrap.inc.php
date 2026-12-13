<?php
/**
 * Gallery module (photo gallery): bootstrap.
 *
 * The entry of the public menu, the path of the management area, the latest
 * album on the home page, the search and the privacy notice (photos of events
 * may show people).
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeSections;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('news', 'gallery', 35, 'Galeria', '/galeria');
    Configure::write('Features.adminUrls.gallery', '/gestao/galeria');
    Configure::write('Features.adminShortcuts.gallery', ['label' => 'Novo álbum de fotografias', 'url' => '/gestao/galeria/novo']);
    Configure::write('Features.adminGroups.gallery', 'content');

    Configure::write('Gallery', [
        // Photos of the latest album shown on the home page.
        'homePhotos' => 4,
    ]);

/**
 * Home page: the latest published album with photos, a few of them.
 */
    HomeSections::register('gallery', 'gallery', HomeSections::SLOT_GALLERY, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        foreach (TableRegistry::get('Gallery.GalleryAlbums')->find('published')->limit(5)->toArray() as $album) {
            $photos = $album->allPhotos();
            if ($photos !== []) {
                return ['album' => $album, 'photos' => array_slice($photos, 0, (int)Configure::read('Gallery.homePhotos')), 'count' => count($photos)];
            }
        }

        return null;
    });

/**
 * Search: the published albums.
 */
    SearchProviders::register('galeria', 'Galeria', 'gallery', function (array $words, int $limit): array {
        $results = [];
        $albums = TableRegistry::get('Gallery.GalleryAlbums')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['GalleryAlbums.title', 'GalleryAlbums.description']))
            ->limit($limit)->toArray();
        foreach ($albums as $album) {
            $results[] = ['title' => (string)$album->title, 'url' => $album->url(), 'excerpt' => SearchProviders::excerpt($album->description), 'date' => $album->taken_on ?: $album->created];
        }

        return $results;
    });

/**
 * Privacy policy: the photos of the gallery may show people.
 */
    PrivacyNotices::register('gallery', 'gallery', 70, fn (): array => [
        'title' => 'Galeria de fotografias',
        'data' => 'Fotografias de atividades e acontecimentos da freguesia, em que podem aparecer pessoas.',
        'purpose' => 'Divulgar a vida da freguesia e as atividades da junta.',
        'basis' => 'Interesse público e legítimo da junta na divulgação da sua atividade (artigo 6.º, n.º 1, alínea e), do RGPD). Quem aparecer numa fotografia e não a quiser no site pode pedir à junta que a retire, pelos contactos desta página.',
        'retention' => 'Enquanto o álbum estiver no site; uma fotografia retirada é apagada com as suas cópias.',
    ]);
