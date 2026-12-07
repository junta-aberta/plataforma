<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin\Traits;

use App\Core\Inbox\Inbox;
use App\Core\Inbox\InboxTypes;
use DateTimeInterface;
use ForbiddenException;
use Nata\ORM\Entity;
use NotFoundException;

/**
 * The common parts of the management page of a request of a module (its
 * heading, the follow-up form, the history with the messages to the person
 * and the internal notes): the module's action calls _followInboxItem() and
 * its template is laid out as Admin/Inbox/_request_head.tpl,
 * _history.tpl and _follow_up.tpl say. The menu marks "Pedidos".
 */
trait FollowsInboxItem {

/**
 * Loads the request of the inbox of a module's row and handles its forms: a
 * message to the person (emailed now), an internal note and the follow-up
 * (status, assignee, deadline). Sets `inbox_item`, `inbox_history` and
 * `inbox_assignees` in the view and the page's title (the request's).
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
        $userId = (int)$this->getAuthUser()->id;
        $this->_menuPath = '/gestao/pedidos';
        $this->_title((string)$item->title);
        $this->set([
            'inbox_item' => $item,
            'inbox_history' => Inbox::history($item),
            'inbox_assignees' => Inbox::assignees(),
            'inbox_back_url' => '/gestao/pedidos?tipo=' . InboxTypes::filter($type),
        ]);

        $message = $this->Form->get('Inbox/Message', ['action' => $returnPath]);
        if ($message->isValid()) {
            Inbox::reply($item, (string)(((array)$message->data())['body'] ?? ''), $userId);
            $this->_putFlash('Mensagem enviada ao freguês por email.');

            return $this->_redirectTo($returnPath . '#inbox-history');
        }
        $note = $this->Form->get('Inbox/Note', ['action' => $returnPath]);
        if ($note->isValid()) {
            Inbox::addNote($item, (string)(((array)$note->data())['body'] ?? ''), $userId);
            $this->_putFlash('Nota guardada.');

            return $this->_redirectTo($returnPath . '#inbox-history');
        }

        $form = $this->Form->get('Inbox/Update', ['action' => $returnPath, 'data' => [
            'status' => (string)$item->status,
            'assignee_id' => (string)$item->assignee_id,
            'due_on' => (string)$item->dueDate(),
            'external_reference' => (string)$item->external_reference,
        ]]);
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        $data['due_on'] = self::_ymd($data['due_on'] ?? '');
        $errors = Inbox::update($item, $data, $userId);
        foreach ($errors as $field => $error) {
            $form->fieldError($field, $error);
        }
        if ($errors !== []) {
            return null;
        }
        $this->_putFlash('Alterações guardadas.');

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
