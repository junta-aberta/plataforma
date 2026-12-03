<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Notices\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use Nata\ORM\Entity;

/**
 * Notices: management (/gestao/avisos).
 */
class Notices extends App {

    use ManagesContent;

/**
 * List of the notices (in force, future and expired).
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New notice.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a notice.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a notice (confirmation, then POST).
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
            'table' => 'Notices.Notices',
            'form' => 'Notices.Notice/Main',
            'url' => '/gestao/avisos',
            'order' => ['Notices.created' => 'DESC', 'Notices.id' => 'DESC'],
            'titles' => [
                'index' => 'Avisos',
                'add' => 'Novo aviso',
                'edit' => 'Editar aviso',
                'delete' => 'Apagar aviso',
            ],
            'messages' => [
                'saved' => 'Aviso guardado.',
                'deleted' => 'Aviso apagado.',
                'notFound' => 'Aviso não encontrado.',
            ],
        ];
    }

/**
 * Each end, when given, is after its start; the end of the occurrence needs
 * its start.
 *
 * @param \Nata\ORM\Entity $entity Notice.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = [];
        $error = $this->_endBeforeStartError($entity->get('starts_at'), $entity->get('ends_at'));
        if ($error !== null) {
            $errors['ends_at'] = $error;
        }
        if (empty($entity->get('occurs_from')) && !empty($entity->get('occurs_until'))) {
            $errors['occurs_from'] = 'Indique também o início.';
        }
        $error = $this->_endBeforeStartError($entity->get('occurs_from'), $entity->get('occurs_until'));
        if ($error !== null) {
            $errors['occurs_until'] = $error;
        }

        return $errors;
    }

}
