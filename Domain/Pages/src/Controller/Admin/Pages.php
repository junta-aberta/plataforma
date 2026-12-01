<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pages\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Content\Slugs;
use Nata\ORM\Entity;
use Nata\ORM\Table;

/**
 * Pages: management (/gestao/paginas).
 */
class Pages extends App {

    use ManagesContent;

/**
 * List of the pages, by title.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New page.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a page.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a page (confirmation, then POST).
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
            'table' => 'Pages.Pages',
            'form' => 'Pages.Page/Main',
            'url' => '/gestao/paginas',
            'order' => ['Pages.title' => 'ASC', 'Pages.id' => 'ASC'],
            'titles' => [
                'index' => 'Páginas',
                'add' => 'Nova página',
                'edit' => 'Editar página',
                'delete' => 'Apagar página',
            ],
            'messages' => [
                'saved' => 'Página guardada.',
                'deleted' => 'Página apagada.',
                'notFound' => 'Página não encontrada.',
            ],
        ];
    }

/**
 * A new page gets a slug from its title, unique in the tenant; an existing one
 * keeps its slug (its public address does not change).
 *
 * @param \Nata\ORM\Entity $entity Page.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        if (empty($entity->get('id')) || (string)$entity->get('slug') === '') {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('title'), $entity->get('id') ? (int)$entity->get('id') : null));
        }
    }

}
