<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Issues\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\FollowsInboxItem;
use Issues\Model\Table\Issues as IssuesTable;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Issues: management (/gestao/ocorrencias). The list is the inbox (type
 * 'issues'); each confirmed issue has its page here, with the inbox's
 * follow-up form. Any management role.
 */
class Issues extends App {

    use FollowsInboxItem;

/**
 * The issues of the inbox.
 *
 * @return \Nata\Http\Response
 */
    public function index() {
        return $this->_redirectTo('/gestao/pedidos?tipo=ocorrencias');
    }

/**
 * An issue: details, photos and the follow-up.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function view($id = null) {
        $issue = $this->_issue((int)$id);
        $this->set([
            'issue' => $issue,
            'photos' => TableRegistry::get('Issues.IssuePhotos')->filesOf((int)$issue->id),
            'flash' => $this->_takeFlash(),
        ]);
        // The point on the freguesia's map, when the issue has one.
        if ($issue->hasLocation()) {
            $this->_streetMap([(float)$issue->longitude, (float)$issue->latitude]);
        } else {
            $this->set('street_map', null);
        }

        return $this->_followInboxItem(IssuesTable::INBOX_TYPE, (int)$issue->id, '/gestao/ocorrencias/' . $issue->id);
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
