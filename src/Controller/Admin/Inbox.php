<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Core\Admin\Reminders;
use App\Core\Calendar\BusinessDays;
use App\Core\Inbox\Inbox as InboxService;
use App\Core\Inbox\InboxTypes;
use App\Core\Inbox\Model\Table\InboxEvents;
use App\Core\Inbox\Model\Table\InboxItems;
use App\Core\Search\SearchProviders;
use DateTimeImmutable;
use MethodNotAllowedException;
use Nata\ORM\TableRegistry;
use NotFoundException;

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
 * List of the requests, by type, status and assignee, with a search in the
 * number, the subject and the name; the type filter shows how many requests
 * each type has with the other filters, and a summary counts the open ones
 * that are late or due by tomorrow.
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

        $search = trim((string)$this->request->query('q'));

        // Every filter but the type: the base of the list and of the counts
        // of the type chips.
        $filtered = function () use ($user, $statusFilter, $assigneeFilter, $search) {
            $query = InboxService::visibleTo((int)$user->id)
                ->andWhere(['InboxItems.status IN' => self::STATUS_FILTERS[$statusFilter][1]]);
            if ($assigneeFilter === 'meus') {
                $query->andWhere(['InboxItems.assignee_id' => (int)$user->id]);
            } elseif ($assigneeFilter === 'ninguem') {
                $query->andWhere(['InboxItems.assignee_id IS' => null]);
            }
            $words = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($words !== []) {
                $query->andWhere(SearchProviders::conditions($words, ['InboxItems.reference', 'InboxItems.title', 'InboxItems.name']));
            }

            return $query;
        };

        $typeCounts = ['' => $filtered()->count()];
        foreach (array_keys($types) as $key) {
            $typeCounts[InboxTypes::filter($key)] = $filtered()->andWhere(['InboxItems.type' => $key])->count();
        }

        $query = $filtered();
        if ($type !== null) {
            $query->andWhere(['InboxItems.type' => $type]);
        }
        $query->order($statusFilter === 'abertos'
            ? ['InboxItems.due_on IS NULL' => 'ASC', 'InboxItems.due_on' => 'ASC', 'InboxItems.created' => 'ASC']
            : ['InboxItems.created' => 'DESC']);

        $this->paginate = ['limit' => 25, 'maxLimit' => 25, 'whitelist' => ['page']];
        $rows = $this->paginate($query)->toArray();
        $pagination = $this->_pagination('InboxItems');
        $otherFilters = array_filter([
            'estado' => $statusFilter,
            'responsavel' => $assigneeFilter,
            'q' => $search,
        ]);
        $pagination['query'] = http_build_query(array_filter(['tipo' => $typeFilter]) + $otherFilters);

        $typeChips = [];
        foreach (['' => 'Todos'] + array_combine(array_map([InboxTypes::class, 'filter'], array_keys($types)), $types) as $key => $label) {
            $chipQuery = http_build_query(array_filter(['tipo' => $key]) + $otherFilters);
            $typeChips[] = [
                'label' => $label,
                'url' => '/gestao/pedidos' . ($chipQuery === '' ? '' : '?' . $chipQuery),
                'count' => $typeCounts[$key] ?? 0,
                'current' => $key === $typeFilter,
            ];
        }
        $assignees = InboxService::assignees();
        $initials = [];
        foreach ($assignees as $assigneeId => $assigneeName) {
            $initials[$assigneeId] = self::initials((string)$assigneeName);
        }

        // Summary of the open requests the user may see (whatever the filters).
        $tomorrow = (new DateTimeImmutable(BusinessDays::today()))->modify('+1 day')->format('Y-m-d');
        $open = fn () => InboxService::visibleTo((int)$user->id)->andWhere(['InboxItems.status IN' => InboxItems::OPEN]);
        $summary = [
            'late' => $open()->andWhere(['InboxItems.due_on <' => BusinessDays::today()])->count(),
            'soon' => $open()->andWhere(['InboxItems.due_on >=' => BusinessDays::today(), 'InboxItems.due_on <=' => $tomorrow])->count(),
            'open' => $open()->count(),
        ];

        $this->set([
            'rows' => $rows,
            'pagination' => $pagination,
            'summary' => $summary,
            'type_chips' => $typeChips,
            'search' => $search,
            'user_id' => (int)$user->id,
            'type_filter' => $typeFilter,
            'status_filters' => self::STATUS_FILTERS,
            'status_filter' => $statusFilter,
            'assignee_filters' => self::ASSIGNEE_FILTERS,
            'assignee_filter' => $assigneeFilter,
            'assignees' => $assignees,
            'assignee_initials' => $initials,
            'return_query' => $pagination['query'],
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * Takes an open request nobody has yet ("Atribuir a mim", in the list), and
 * goes back to the list with the same filters. POST only.
 *
 * @param string|null $id Request.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 * @throws \NotFoundException Missing, or a request the user may not see.
 */
    public function assignToMe($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Atribuir a mim».');
        }
        $user = $this->getAuthUser();
        $item = TableRegistry::get('Inbox.InboxItems')->find()->where(['InboxItems.id' => (int)$id])->first();
        if ($item === null || !InboxService::canSee($item, (int)$user->id)) {
            throw new NotFoundException('Pedido não encontrado.');
        }
        if ($item->assignee_id !== null) {
            $this->_putFlash('Este pedido já tem responsável: ' . (InboxService::assignees()[(int)$item->assignee_id] ?? 'outra pessoa') . '.');
        } elseif (!in_array((string)$item->status, InboxItems::OPEN, true)) {
            $this->_putFlash('Este pedido já está fechado.');
        } elseif (InboxService::assignTo($item, (int)$user->id)) {
            $this->_putFlash('Ficou responsável pelo pedido «' . $item->title . '».');
        } else {
            $this->_putFlash('Este pedido já tem responsável.');
        }
        $query = (string)$this->request->data('voltar');

        return $this->_redirectBack('/gestao/pedidos' . (preg_match('/^[A-Za-z0-9_=&%.+-]*$/', $query) === 1 && $query !== '' ? '?' . $query : ''));
    }

/**
 * «Lembrar {nome}» of the dashboard (POST with CSRF): emails whoever has the
 * open request (App\Core\Admin\Reminders, at most once a day) and notes it in
 * the history (an action, never shown to the person who asked).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Not a POST.
 * @throws \NotFoundException The request does not exist or the user may not see it.
 */
    public function remind($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Lembrar».');
        }
        $user = $this->getAuthUser();
        $item = TableRegistry::get('Inbox.InboxItems')->find()->where(['InboxItems.id' => (int)$id])->first();
        if ($item === null || !InboxService::canSee($item, (int)$user->id)) {
            throw new NotFoundException('Pedido não encontrado.');
        }
        if ($item->assignee_id === null || !$item->isOpen()) {
            $this->_putFlash('Este pedido já não tem a quem lembrar.');

            return $this->_redirectTo('/gestao');
        }
        $assigneeId = (int)$item->assignee_id;
        $name = InboxService::assignees()[$assigneeId] ?? 'outra pessoa';
        $deadline = $item->deadline();
        $problem = Reminders::send('inbox-' . $item->id, $assigneeId, (int)$user->id, sprintf('o pedido «%s» (%s)', $item->title, $item->typeLabel()), mb_strtolower($deadline['label']), $item->adminPath());
        if ($problem !== null) {
            $this->_putFlash($problem);
        } else {
            InboxService::record($item, InboxEvents::ACTION, (int)$user->id, ['body' => sprintf('Lembrete enviado a %s.', $name)]);
            $this->_putFlash(sprintf('Lembrete enviado a %s.', $name));
        }

        return $this->_redirectTo('/gestao');
    }

/**
 * Concludes a request (POST with CSRF): the main action of the "Próximo passo"
 * box of the types without one of their own. The type's guard may refuse it
 * (e.g. a check at the counter still missing); the person gets the email of
 * the new status.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 * @throws \NotFoundException Missing, or a request the user may not see.
 */
    public function conclude($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Concluir pedido».');
        }
        $user = $this->getAuthUser();
        $item = TableRegistry::get('Inbox.InboxItems')->find()->where(['InboxItems.id' => (int)$id])->first();
        if ($item === null || !InboxService::canSee($item, (int)$user->id)) {
            throw new NotFoundException('Pedido não encontrado.');
        }
        $refusal = $item->isOpen() ? InboxTypes::refusal($item, InboxItems::DONE) : 'Este pedido já está fechado.';
        if ($refusal !== null) {
            $this->_putFlash($refusal);
        } else {
            InboxService::setStatus($item, InboxItems::DONE, [], (int)$user->id);
            $this->_putFlash('Pedido concluído. O freguês recebeu um email com o novo estado.');
        }

        return $this->_redirectTo($item->adminPath());
    }

}
