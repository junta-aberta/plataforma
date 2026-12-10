<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Gallery\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesPhotos;
use App\Core\Content\Slugs;
use App\Core\Files\Photos;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;

/**
 * Photo gallery: management (/gestao/galeria). An album is a content like the
 * pages, with its photos in the photos field (ManagesPhotos: several at a
 * time, each with its description, in order, one as the cover).
 */
class Gallery extends App {

    use ManagesContent;
    use ManagesPhotos;

/**
 * List of the albums, the most recent first, with their cover.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New album.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit an album and its photos.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete an album with its photos (confirmation, then POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        return $this->_contentDelete((int)$id);
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Gallery.GalleryAlbums',
            'form' => 'Gallery.GalleryAlbum/Main',
            'url' => '/gestao/galeria',
            'order' => ['GalleryAlbums.taken_on' => 'DESC', 'GalleryAlbums.created' => 'DESC', 'GalleryAlbums.id' => 'DESC'],
            'contain' => [Photos::ASSOCIATION],
            'titles' => [
                'index' => 'Galeria',
                'add' => 'Novo álbum',
                'edit' => 'Editar álbum',
                'delete' => 'Apagar álbum',
            ],
            'messages' => [
                'saved' => 'Álbum guardado.',
                'deleted' => 'Álbum apagado.',
                'notFound' => 'Álbum não encontrado.',
            ],
        ];
    }

/**
 * A new album gets a slug from its title, unique in the tenant; an existing
 * one keeps its slug (its public address does not change). The fields of the
 * photos are not columns.
 *
 * @param \Nata\ORM\Entity $entity Album.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        if (empty($entity->get('id')) || (string)$entity->get('slug') === '') {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('title'), $entity->get('id') ? (int)$entity->get('id') : null));
        }
        if ((string)$entity->get('taken_on') === '') {
            $entity->set('taken_on', null);
        }
        $this->_photosBeforeSave($entity);
    }

/**
 * The photos and the point of interest of the cover as the form's values.
 *
 * @param \Nata\ORM\Entity $entity Album.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_photosPrepare($entity);
    }

/**
 * The photos field without JavaScript, and the warning about the cover's size.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Album.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_photosFormReady($form, $entity, 'aparecer em grande na partilha');
    }

/**
 * The photos sent must be acceptable.
 *
 * @param \Nata\ORM\Entity $entity Album.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        return $this->_photosErrors($entity, $this->_contentForm, Photos::MAX);
    }

/**
 * Saves the photos (new, kept, removed; the cover).
 *
 * @param \Nata\ORM\Entity $entity Album.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $this->_photosAfterSave($entity, 'gallery');
    }

/**
 * Deletes the photos of a deleted album.
 *
 * @param \Nata\ORM\Entity $entity Album.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_photosAfterDelete($entity);
    }

}
