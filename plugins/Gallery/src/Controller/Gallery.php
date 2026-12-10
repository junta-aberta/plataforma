<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Gallery\Controller;

use App\Controller\App;
use App\Core\Content\OpenGraph;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Photo gallery (/galeria): the published albums and an album's photos, as
 * the gallery of the contents (shared/_gallery.tpl: links to the large
 * copies, opened in the lightbox; without JavaScript, by the browser).
 */
class Gallery extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'album']);

        return $result;
    }

/**
 * The published albums, the most recent first, with their cover.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Galeria');
        $this->set('albums', $this->_paginatePublic(TableRegistry::get('Gallery.GalleryAlbums')->find('published'), 12));
    }

/**
 * An album: its text and all its photos.
 *
 * @param string|null $slug Slug.
 * @return void
 * @throws \NotFoundException Missing or not published.
 */
    public function album($slug = null): void {
        $album = TableRegistry::get('Gallery.GalleryAlbums')->find('published')
            ->andWhere(['GalleryAlbums.slug' => (string)$slug])
            ->first();
        if ($album === null) {
            throw new NotFoundException('Álbum não encontrado.');
        }
        $this->_title((string)$album->title);
        if ($album->description) {
            $this->set('description', mb_substr((string)$album->description, 0, 160));
        }
        // Shared on the social networks with its cover.
        $this->_openGraph(['image' => OpenGraph::photo($album->cover(), (string)$album->title)]);
        $this->set('album', $album);
    }

}
