<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Events\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * Events (agenda): management (/gestao/agenda).
 */
class Events extends App {

    use ManagesContent;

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
 * The end, when given, is after the start; the kind is one of Events.kinds.
 *
 * @param \Nata\ORM\Entity $entity Event.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = [];
        if (!isset(((array)Configure::read('Events.kinds'))[(string)$entity->get('kind')])) {
            $errors['kind'] = 'Escolha o tipo.';
        }
        $error = $this->_endBeforeStartError($entity->get('starts_at'), $entity->get('ends_at'));
        if ($error !== null) {
            $errors['ends_at'] = $error;
        }

        return $errors;
    }

}
