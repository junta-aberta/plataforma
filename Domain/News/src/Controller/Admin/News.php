<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Content\Slugs;
use Nata\ORM\Entity;
use Nata\ORM\Table;

/**
 * News: management (/gestao/noticias).
 */
class News extends App {

    use ManagesContent;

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
        return $this->_contentEdit(null);
    }

/**
 * Edit a news item.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a news item (confirmation, then POST).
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
 * A new news item gets a slug from its title, unique in the tenant; an existing
 * one keeps its slug (its public address does not change).
 *
 * @param \Nata\ORM\Entity $entity News item.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        if (empty($entity->get('id')) || (string)$entity->get('slug') === '') {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('title'), $entity->get('id') ? (int)$entity->get('id') : null));
        }
    }

}
