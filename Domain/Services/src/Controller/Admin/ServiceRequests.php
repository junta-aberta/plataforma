<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\FollowsInboxItem;
use Domain\Services\Model\Table\ServiceRequests as ServiceRequestsTable;
use Domain\Services\Service\OnlineRequests;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Services: a request in the management area (/gestao/servicos/pedidos/<id>).
 * The list is the inbox (type 'services'); here are the answers, the
 * witnesses, the documents, the checks made at the counter and the inbox's
 * follow-up form. The requests of a service with sensitive data need the
 * 'services/restricted' permission (the inbox's row carries it).
 */
class ServiceRequests extends App {

    use FollowsInboxItem;

/**
 * The service requests of the inbox.
 *
 * @return \Nata\Http\Response
 */
    public function index() {
        return $this->_redirectTo('/gestao/pedidos?tipo=servicos');
    }

/**
 * A request and its follow-up.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function view($id = null) {
        $request = $this->_serviceRequest((int)$id);
        $path = '/gestao/servicos/pedidos/' . $request->id;
        $this->_title(sprintf('Pedido n.º %d', $request->number));
        $users = $this->_userNames([(int)$request->identity_checked_by, (int)$request->witnesses_checked_by]);
        $this->set([
            'service_request' => $request,
            'service' => TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$request->service_id])->first(),
            'attachments' => TableRegistry::get('Services.ServiceRequestFiles')->filesOf((int)$request->id),
            'checked_by' => $users,
            'flash' => $this->_takeFlash(),
        ]);

        return $this->_followInboxItem(ServiceRequestsTable::INBOX_TYPE, (int)$request->id, $path);
    }

/**
 * Records a check made at the counter (POST with CSRF): the identity of the
 * fregues or the witnesses.
 *
 * @param string|null $id Id.
 * @param string|null $check 'identidade' or 'testemunhas'.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function check($id = null, $check = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão da página do pedido.');
        }
        $request = $this->_serviceRequest((int)$id);
        $this->_inboxItem(ServiceRequestsTable::INBOX_TYPE, (int)$request->id);
        $isIdentity = $check === 'identidade';
        (new OnlineRequests())->recordCheck($request, $isIdentity ? 'identity' : 'witnesses', $this->getAuthUser());
        $this->_putFlash($isIdentity ? 'Identificação registada.' : 'Confirmação das testemunhas registada.');

        return $this->_redirectTo('/gestao/servicos/pedidos/' . $request->id);
    }

/**
 * A confirmed request of the tenant (the inbox's row decides who sees it).
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing, of another tenant or not confirmed.
 */
    private function _serviceRequest(int $id): Entity {
        $request = TableRegistry::get('Services.ServiceRequests')->find('confirmed')->andWhere(['ServiceRequests.id' => $id])->first();
        if ($request === null) {
            throw new NotFoundException('Pedido não encontrado.');
        }

        return $request;
    }

/**
 * Names of some accounts: id => name.
 *
 * @param array<int, int> $ids Ids (0 is ignored).
 * @return array<int, string>
 */
    private function _userNames(array $ids): array {
        $ids = array_values(array_filter(array_unique($ids)));
        if ($ids === []) {
            return [];
        }
        $names = [];
        foreach (TableRegistry::get('Auth.Users')->find()->where(['Users.id IN' => $ids])->toArray() as $user) {
            $names[(int)$user->id] = (string)$user->name;
        }

        return $names;
    }

}
