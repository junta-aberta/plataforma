<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Core\Inbox\Inbox as InboxService;
use App\Core\Inbox\InboxTypes;
use App\Core\Inbox\Model\Table\InboxItems;

/**
 * The inbox (caixa de pedidos, /gestao/pedidos): every request that reached the
 * junta (contact, issues, services...), with its type, status, assignee and
 * deadline; the open ones first by deadline. Each request opens on its
 * module's page, where it is followed up. A request with sensitive data only
 * appears to whoever has its permission.
 */
class Inbox extends App {

/**
 * Filters of the status: key of the query string => [label, statuses].
 *
 * @var array<string, array{0: string, 1: array<int, string>}>
 */
    public const STATUS_FILTERS = [
        'abertos' => ['Por tratar', InboxItems::OPEN],
        'fechados' => ['Fechados', InboxItems::CLOSED],
        'todos' => ['Todos', [InboxItems::NEW, InboxItems::IN_PROGRESS, InboxItems::WAITING, InboxItems::FORWARDED, InboxItems::DONE, InboxItems::REJECTED]],
    ];

/**
 * Filters of the assignee: key of the query string => label.
 *
 * @var array<string, string>
 */
    public const ASSIGNEE_FILTERS = [
        'todos' => 'De todos',
        'meus' => 'Comigo',
        'ninguem' => 'Sem responsável',
    ];

/**
 * List of the requests, by type, status and assignee.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Pedidos');
        $user = $this->getAuthUser();
        $types = InboxTypes::enabled();
        $filters = InboxTypes::filters();

        $typeFilter = (string)$this->request->query('tipo');
        $type = $filters[$typeFilter] ?? null;
        if ($type === null || !isset($types[$type])) {
            $typeFilter = '';
            $type = null;
        }
        $statusFilter = (string)$this->request->query('estado');
        if (!isset(self::STATUS_FILTERS[$statusFilter])) {
            $statusFilter = 'abertos';
        }
        $assigneeFilter = (string)$this->request->query('responsavel');
        if (!isset(self::ASSIGNEE_FILTERS[$assigneeFilter])) {
            $assigneeFilter = 'todos';
        }

        $query = InboxService::visibleTo((int)$user->id)
            ->andWhere(['InboxItems.status IN' => self::STATUS_FILTERS[$statusFilter][1]]);
        if ($type !== null) {
            $query->andWhere(['InboxItems.type' => $type]);
        }
        if ($assigneeFilter === 'meus') {
            $query->andWhere(['InboxItems.assignee_id' => (int)$user->id]);
        } elseif ($assigneeFilter === 'ninguem') {
            $query->andWhere(['InboxItems.assignee_id IS' => null]);
        }
        $query->order($statusFilter === 'abertos'
            ? ['InboxItems.due_on IS NULL' => 'ASC', 'InboxItems.due_on' => 'ASC', 'InboxItems.created' => 'ASC']
            : ['InboxItems.created' => 'DESC']);

        $this->paginate = ['limit' => 25, 'maxLimit' => 25, 'whitelist' => ['page']];
        $rows = $this->paginate($query)->toArray();
        $pagination = $this->_pagination('InboxItems');
        $pagination['query'] = http_build_query(array_filter([
            'tipo' => $typeFilter,
            'estado' => $statusFilter,
            'responsavel' => $assigneeFilter,
        ]));

        $typeOptions = [];
        foreach ($types as $key => $label) {
            $typeOptions[InboxTypes::filter($key)] = $label;
        }
        $this->set([
            'rows' => $rows,
            'pagination' => $pagination,
            'type_options' => $typeOptions,
            'type_filter' => $typeFilter,
            'status_filters' => self::STATUS_FILTERS,
            'status_filter' => $statusFilter,
            'assignee_filters' => self::ASSIGNEE_FILTERS,
            'assignee_filter' => $assigneeFilter,
            'assignees' => InboxService::assignees(),
        ]);
    }

}
