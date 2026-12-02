<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Requests\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\FollowsInboxItem;
use Domain\Requests\Model\Table\ContactRequests;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Contact messages: management (/gestao/contacto). The list is the inbox
 * (type 'requests'); each confirmed message has its page here, with the
 * inbox's follow-up form (the answer is emailed to the sender). Any
 * management role.
 */
class Requests extends App {

    use FollowsInboxItem;

/**
 * The messages of the inbox.
 *
 * @return \Nata\Http\Response
 */
    public function index() {
        return $this->_redirectTo('/gestao/pedidos?tipo=contacto');
    }

/**
 * A message and its follow-up.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function view($id = null) {
        $request = $this->_message((int)$id);
        $this->_title(sprintf('Pedido n.º %d', $request->number));
        $this->set([
            'contact_request' => $request,
            'flash' => $this->_takeFlash(),
        ]);

        return $this->_followInboxItem(ContactRequests::INBOX_TYPE, (int)$request->id, '/gestao/contacto/' . $request->id);
    }

/**
 * A confirmed message of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing, of another tenant or not confirmed.
 */
    private function _message(int $id): Entity {
        $request = TableRegistry::get('Requests.ContactRequests')->find('confirmed')->andWhere(['ContactRequests.id' => $id])->first();
        if ($request === null) {
            throw new NotFoundException('Pedido não encontrado.');
        }

        return $request;
    }

}
