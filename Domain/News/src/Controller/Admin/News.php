<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesImage;
use App\Core\Content\Slugs;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * News: management (/gestao/noticias). A news item may have an image
 * (ManagesImage: optional, replaceable or removable, with its description or
 * marked as decorative and its point of interest).
 */
class News extends App {

    use ManagesContent;
    use ManagesImage;

/**
 * List of the news (drafts, scheduled and published).
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New news item.
 *
 * @return mixed
 */
    public function add() {
        $this->_setImageVars(null, 'aparecer em grande na página da notícia');

        return $this->_contentEdit(null);
    }

/**
 * Edit a news item.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        $this->_setImageVars($this->_contentRow(TableRegistry::get('News.NewsItems'), (int)$id), 'aparecer em grande na página da notícia');

        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a news item and its image (confirmation, then POST).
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
            'table' => 'News.NewsItems',
            'form' => 'News.NewsItem/Main',
            'url' => '/gestao/noticias',
            'order' => ['NewsItems.published_at IS NULL' => 'DESC', 'NewsItems.published_at' => 'DESC', 'NewsItems.id' => 'DESC'],
            'titles' => [
                'index' => 'Notícias',
                'add' => 'Nova notícia',
                'edit' => 'Editar notícia',
                'delete' => 'Apagar notícia',
            ],
            'messages' => [
                'saved' => 'Notícia guardada.',
                'deleted' => 'Notícia apagada.',
                'notFound' => 'Notícia não encontrada.',
            ],
        ];
    }

/**
 * The point of interest of the image as the form's value.
 *
 * @param \Nata\ORM\Entity $entity News item.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_imageForm($entity);
    }

/**
 * The image, when one is sent or kept, must be acceptable and described (or
 * decorative).
 *
 * @param \Nata\ORM\Entity $entity News item.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        return $this->_imageErrors($entity);
    }

/**
 * A new news item gets a slug from its title, unique in the tenant; an existing
 * one keeps its slug (its public address does not change). Then the image.
 *
 * @param \Nata\ORM\Entity $entity News item.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        if (empty($entity->get('id')) || (string)$entity->get('slug') === '') {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('title'), $entity->get('id') ? (int)$entity->get('id') : null));
        }
        $this->_imageBeforeSave($entity, 'news');
    }

/**
 * Deletes the image a new one replaced (or that was removed).
 *
 * @param \Nata\ORM\Entity $entity News item.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $this->_imageAfterSave();
    }

/**
 * Deletes the image of a deleted news item.
 *
 * @param \Nata\ORM\Entity $entity News item.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_imageAfterDelete($entity);
    }

}
