<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pages\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesPhotos;
use App\Core\Content\Slugs;
use App\Core\Files\Photos;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Pages\Model\Entity\Page;

/**
 * Pages: management (/gestao/paginas), each with its photos (ManagesPhotos:
 * the cover, large at the top of the page, and the others as a gallery).
 */
class Pages extends App {

    use ManagesContent;
    use ManagesPhotos;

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
 * keeps its slug (its public address does not change). The fields of the
 * photos are not columns. A page that becomes the page of a section of the
 * menu takes the mark from the one that had it (one per section).
 *
 * @param \Nata\ORM\Entity $entity Page.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        if (empty($entity->get('id')) || (string)$entity->get('slug') === '') {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('title'), $entity->get('id') ? (int)$entity->get('id') : null));
        }
        // One page per section of the menu: the one chosen takes the mark.
        $section = (string)$entity->get('menu_section');
        $entity->set('menu_section', isset(Page::MENU_SECTIONS[$section]) ? $section : null);
        if ($entity->get('menu_section') !== null) {
            $conditions = ['Pages.menu_section' => $section];
            if ($entity->get('id')) {
                $conditions['Pages.id !='] = (int)$entity->get('id');
            }
            $table->updateAll(['menu_section' => null], $conditions);
        }
        $this->_photosBeforeSave($entity);
    }

/**
 * The photos and the point of interest of the cover as the form's values.
 *
 * @param \Nata\ORM\Entity $entity Page.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_photosPrepare($entity);
    }

/**
 * The photos field without JavaScript, and the warning about the cover's size.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Page.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_photosFormReady($form, $entity, 'aparecer em grande na página');
    }

/**
 * The photos sent must be acceptable.
 *
 * @param \Nata\ORM\Entity $entity Page.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        return $this->_photosErrors($entity, $this->_contentForm, Photos::MAX);
    }

/**
 * Saves the photos (new, kept, removed; the cover).
 *
 * @param \Nata\ORM\Entity $entity Page.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $this->_photosAfterSave($entity, 'pages');
    }

/**
 * Deletes the photos of a deleted page.
 *
 * @param \Nata\ORM\Entity $entity Page.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_photosAfterDelete($entity);
    }

}
