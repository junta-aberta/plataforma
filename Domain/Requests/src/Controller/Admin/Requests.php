<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Requests\Controller\Admin;

use App\Controller\Admin\App;
use Domain\Requests\Model\Table\ContactRequests;
use Domain\Requests\Service\ContactMessages;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Contact messages: management (/gestao/pedidos). Only confirmed messages; any
 * management role.
 */
class Requests extends App {

/**
 * Filters of the list: key of the query string => [label, statuses].
 *
 * @var array<string, array{0: string, 1: array<int, string>}>
 */
    public const FILTERS = [
        'por-responder' => ['Por responder', [ContactRequests::OPEN]],
        'respondidos' => ['Respondidos', [ContactRequests::ANSWERED]],
        'fechados' => ['Fechados', [ContactRequests::CLOSED]],
        'todos' => ['Todos', ContactRequests::MANAGED_STATUSES],
    ];

/**
 * List of the confirmed messages, by filter (default: to answer).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Pedidos e mensagens');
        $filter = (string)$this->request->query('estado');
        if (!isset(self::FILTERS[$filter])) {
            $filter = 'por-responder';
        }
        $query = TableRegistry::get('Requests.ContactRequests')->find('confirmed', ['status' => self::FILTERS[$filter][1]]);
        $this->paginate = ['limit' => 20, 'maxLimit' => 20, 'whitelist' => ['page']];
        $rows = $this->paginate($query)->toArray();
        $pagination = $this->_pagination('ContactRequests');
        $pagination['query'] = 'estado=' . $filter;

        $this->set([
            'rows' => $rows,
            'pagination' => $pagination,
            'filters' => self::FILTERS,
            'filter' => $filter,
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * A message and the answer form.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function view($id = null) {
        $request = $this->_request((int)$id);
        $this->_title(sprintf('Pedido n.º %d', $request->number));
        $form = $this->Form->get('Requests.ContactRequest/Update', ['data' => [
            'status' => (string)$request->status,
            'response' => (string)$request->response,
            'internal_notes' => (string)$request->internal_notes,
        ]]);
        $this->set(['contact_request' => $request, 'flash' => $this->_takeFlash()]);
        if (!$form->isValid()) {
            return null;
        }

        $status = (string)$form->data('status');
        if (!in_array($status, ContactRequests::MANAGED_STATUSES, true)) {
            $form->fieldError('status', 'Escolha um estado.');

            return null;
        }
        (new ContactMessages())->update($request, $status, (string)$form->data('response'), (string)$form->data('internal_notes'));
        $this->_putFlash('Pedido guardado.');

        return $this->_redirectTo('/gestao/pedidos/' . $request->id);
    }

/**
 * A confirmed message of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing, of another tenant or not confirmed.
 */
    private function _request(int $id): Entity {
        $request = TableRegistry::get('Requests.ContactRequests')->find('confirmed')->andWhere(['ContactRequests.id' => $id])->first();
        if ($request === null) {
            throw new NotFoundException('Pedido não encontrado.');
        }

        return $request;
    }

}
