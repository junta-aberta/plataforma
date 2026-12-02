<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin\Traits;

use App\Core\Inbox\Inbox;
use DateTimeInterface;
use ForbiddenException;
use Nata\ORM\Entity;
use NotFoundException;

/**
 * The follow-up form of the inbox (status, assignee, deadline, answer) on the
 * management page of a request of a module: the module's action calls
 * _followInboxItem() and its template includes Admin/Inbox/_follow_up.tpl.
 */
trait FollowsInboxItem {

/**
 * Loads the request of the inbox of a module's row and handles its follow-up
 * form. Sets `inbox_item` in the view.
 *
 * @param string $type Type (InboxTypes).
 * @param int $sourceId Module's row.
 * @param string $returnPath Page to go back to after saving.
 * @return \Nata\Http\Response|null A redirect after saving, else null.
 * @throws \NotFoundException No request in the inbox.
 * @throws \ForbiddenException A request the user may not see.
 */
    protected function _followInboxItem(string $type, int $sourceId, string $returnPath) {
        $item = $this->_inboxItem($type, $sourceId);
        $form = $this->Form->get('Inbox/Update', ['action' => $returnPath, 'data' => [
            'status' => (string)$item->status,
            'assignee_id' => (string)$item->assignee_id,
            'due_on' => (string)$item->dueDate(),
            'external_reference' => (string)$item->external_reference,
            'response' => (string)$item->response,
            'internal_notes' => (string)$item->internal_notes,
        ]]);
        $this->set('inbox_item', $item);
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        $data['due_on'] = self::_ymd($data['due_on'] ?? '');
        $errors = Inbox::update($item, $data);
        foreach ($errors as $field => $message) {
            $form->fieldError($field, $message);
        }
        if ($errors !== []) {
            return null;
        }
        $this->_putFlash('Pedido guardado.');

        return $this->_redirectTo($returnPath);
    }

/**
 * The request of the inbox of a module's row, if the user may see it.
 *
 * @param string $type Type.
 * @param int $sourceId Module's row.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException No request in the inbox.
 * @throws \ForbiddenException A request the user may not see.
 */
    protected function _inboxItem(string $type, int $sourceId): Entity {
        $item = Inbox::forSource($type, $sourceId);
        if ($item === null) {
            throw new NotFoundException('Pedido não encontrado.');
        }
        if (!Inbox::canSee($item, (int)$this->getAuthUser()->id)) {
            throw new ForbiddenException('Este pedido tem dados sensíveis. Peça a permissão ao administrador da junta.');
        }

        return $item;
    }

/**
 * A date of a form as Y-m-d ('' when empty).
 *
 * @param mixed $value Value.
 * @return string
 */
    private static function _ymd(mixed $value): string {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return substr(trim((string)$value), 0, 10);
    }

}
