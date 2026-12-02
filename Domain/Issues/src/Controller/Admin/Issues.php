<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Issues\Controller\Admin;

use App\Controller\Admin\App;
use Domain\Issues\Model\Table\Issues as IssuesTable;
use Domain\Issues\Service\IssueReports;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Issues: management (/gestao/ocorrencias). Only confirmed issues; any
 * management role.
 */
class Issues extends App {

/**
 * Filters of the list: key of the query string => [label, statuses].
 *
 * @var array<string, array{0: string, 1: array<int, string>}>
 */
    public const FILTERS = [
        'por-resolver' => ['Por resolver', [IssuesTable::OPEN, IssuesTable::IN_PROGRESS]],
        'resolvidas' => ['Resolvidas', [IssuesTable::RESOLVED]],
        'nao-aceites' => ['Não aceites', [IssuesTable::REJECTED]],
        'todas' => ['Todas', IssuesTable::MANAGED_STATUSES],
    ];

/**
 * List of the confirmed issues, by filter (default: to solve).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Ocorrências');
        $filter = (string)$this->request->query('estado');
        if (!isset(self::FILTERS[$filter])) {
            $filter = 'por-resolver';
        }
        $query = TableRegistry::get('Issues.Issues')->find('confirmed', ['status' => self::FILTERS[$filter][1]]);
        $this->paginate = ['limit' => 20, 'maxLimit' => 20, 'whitelist' => ['page']];
        $rows = $this->paginate($query)->toArray();
        $pagination = $this->_pagination('Issues');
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
 * An issue: details, photos and the follow-up form.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function view($id = null) {
        $issue = $this->_issue((int)$id);
        $this->_title(sprintf('Ocorrência n.º %d', $issue->number));
        $form = $this->Form->get('Issues.Issue/Update', ['data' => [
            'status' => (string)$issue->status,
            'response' => (string)$issue->response,
            'internal_notes' => (string)$issue->internal_notes,
        ]]);
        $this->set([
            'issue' => $issue,
            'photos' => TableRegistry::get('Issues.IssuePhotos')->filesOf((int)$issue->id),
            'flash' => $this->_takeFlash(),
        ]);
        if (!$form->isValid()) {
            return null;
        }

        $status = (string)$form->data('status');
        if (!in_array($status, IssuesTable::MANAGED_STATUSES, true)) {
            $form->fieldError('status', 'Escolha um estado.');

            return null;
        }
        (new IssueReports())->update($issue, $status, (string)$form->data('response'), (string)$form->data('internal_notes'));
        $this->_putFlash('Ocorrência guardada.');

        return $this->_redirectTo('/gestao/ocorrencias/' . $issue->id);
    }

/**
 * A confirmed issue of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing, of another tenant or not confirmed.
 */
    private function _issue(int $id): Entity {
        $issue = TableRegistry::get('Issues.Issues')->find('confirmed')->andWhere(['Issues.id' => $id])->first();
        if ($issue === null) {
            throw new NotFoundException('Ocorrência não encontrada.');
        }

        return $issue;
    }

}
