<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Activity\Controller\Admin;

use Activity\Model\Table\ActivityEntries;
use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesImage;
use App\Core\Calendar\BusinessDays;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Activity of the junta: management (/gestao/atividade). Each piece of work
 * has its category, day, place, a short text and an optional photo
 * (ManagesImage: with its description or marked as decorative).
 */
class Activity extends App {

    use ManagesContent;
    use ManagesImage;

/**
 * What the large use of an image is, for the warning of the image field.
 *
 * @var string
 */
    private const LARGE_USE = 'a página do trabalho e a partilha nas redes sociais';

/**
 * List of the work registered, the latest first.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * Register a piece of work.
 *
 * @return mixed
 */
    public function add() {
        $this->_setImageVars(null, self::LARGE_USE);

        return $this->_contentEdit(null);
    }

/**
 * Edit a piece of work.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        $this->_setImageVars($this->_contentRow(TableRegistry::get('Activity.ActivityEntries'), (int)$id), self::LARGE_USE);

        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a piece of work and its photo (confirmation, then POST).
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
            'table' => 'Activity.ActivityEntries',
            'form' => 'Activity.ActivityEntry/Main',
            'url' => '/gestao/atividade',
            'order' => ['ActivityEntries.done_on' => 'DESC', 'ActivityEntries.id' => 'DESC'],
            'titles' => [
                'index' => 'Atividade da junta',
                'add' => 'Registar trabalho',
                'edit' => 'Editar trabalho',
                'delete' => 'Apagar trabalho',
            ],
            'messages' => [
                'saved' => 'Trabalho guardado.',
                'deleted' => 'Trabalho apagado.',
                'notFound' => 'Trabalho não encontrado.',
            ],
            'defaults' => ['category' => 'works', 'done_on' => BusinessDays::today(), 'published' => 1],
        ];
    }

/**
 * The point of interest of the photo as the form's value.
 *
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_imageForm($entity);
    }

/**
 * The box of the photo says when a new one replaces the current one.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_imageFormReady($form, $entity->isNew() ? null : $entity);
    }

/**
 * The category is of the list; the photo, when one is sent or kept, is
 * acceptable and described (or decorative).
 *
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = $this->_imageErrors($entity, $this->_contentForm);
        if (!isset(ActivityEntries::CATEGORIES[(string)$entity->get('category')])) {
            $errors['category'] = 'Escolha a categoria.';
        }

        return $errors;
    }

/**
 * Cleans the fields and stores the photo.
 *
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $entity->set('title', trim((string)$entity->get('title')));
        $entity->set('place', trim((string)$entity->get('place')) ?: null);
        $entity->set('body', trim((string)$entity->get('body')) ?: null);
        $published = $entity->get('published');
        $entity->set('published', (int)(is_array($published) ? in_array('1', array_map('strval', $published), true) : (bool)$published));
        $this->_imageBeforeSave($entity, 'activity');
    }

/**
 * Deletes the photo a new one replaced (or that was removed).
 *
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $this->_imageAfterSave();
    }

/**
 * Deletes the photo of a deleted piece of work.
 *
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_imageAfterDelete($entity);
    }

}
