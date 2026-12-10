<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Events\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesPhotos;
use App\Core\Files\Photos;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;

/**
 * Events (agenda): management (/gestao/agenda), each with its photos
 * (ManagesPhotos: the cover, at the top of its page, and the others as a gallery).
 */
class Events extends App {

    use ManagesContent;
    use ManagesPhotos;

/**
 * List of the events, the latest start first.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New event.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit an event.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete an event (confirmation, then POST).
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
            'table' => 'Events.Events',
            'form' => 'Events.Event/Main',
            'url' => '/gestao/agenda',
            'order' => ['Events.starts_at' => 'DESC', 'Events.id' => 'DESC'],
            'titles' => [
                'index' => 'Agenda',
                'add' => 'Novo evento',
                'edit' => 'Editar evento',
                'delete' => 'Apagar evento',
            ],
            'messages' => [
                'saved' => 'Evento guardado.',
                'deleted' => 'Evento apagado.',
                'notFound' => 'Evento não encontrado.',
            ],
            'defaults' => ['kind' => 'event'],
        ];
    }

/**
 * The end, when given, is after the start; the kind is one of Events.kinds;
 * the photos sent are acceptable.
 *
 * @param \Nata\ORM\Entity $entity Event.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = $this->_photosErrors($entity, $this->_contentForm, Photos::MAX);
        if (!isset(((array)Configure::read('Events.kinds'))[(string)$entity->get('kind')])) {
            $errors['kind'] = 'Escolha o tipo.';
        }
        $error = $this->_endBeforeStartError($entity->get('starts_at'), $entity->get('ends_at'));
        if ($error !== null) {
            $errors['ends_at'] = $error;
        }

        return $errors;
    }

/**
 * The photos and the point of interest of the cover as the form's values.
 *
 * @param \Nata\ORM\Entity $entity Event.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_photosPrepare($entity);
    }

/**
 * The photos field without JavaScript, and the warning about the cover's size.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Event.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_photosFormReady($form, $entity, 'aparecer em grande na página');
    }

/**
 * The fields of the photos are not columns.
 *
 * @param \Nata\ORM\Entity $entity Event.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $this->_photosBeforeSave($entity);
    }

/**
 * Saves the photos (new, kept, removed; the cover).
 *
 * @param \Nata\ORM\Entity $entity Event.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $this->_photosAfterSave($entity, 'events');
    }

/**
 * Deletes the photos of a deleted event.
 *
 * @param \Nata\ORM\Entity $entity Event.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_photosAfterDelete($entity);
    }

}
