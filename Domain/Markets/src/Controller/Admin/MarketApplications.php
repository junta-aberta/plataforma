<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\FollowsInboxItem;
use Domain\Markets\Model\Table\MarketApplications as MarketApplicationsTable;
use Domain\Markets\Service\VendorApplications;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Vendors' applications: management (/gestao/feiras/candidaturas). The list
 * is the inbox (type 'markets'); each confirmed application has its page here,
 * with the stall and the inbox's follow-up form. Any management role.
 */
class MarketApplications extends App {

    use FollowsInboxItem;

/**
 * The applications of the inbox.
 *
 * @return \Nata\Http\Response
 */
    public function index() {
        return $this->_redirectTo('/gestao/pedidos?tipo=feiras');
    }

/**
 * An application, its stall and its follow-up.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function view($id = null) {
        $application = $this->_application((int)$id);
        $stalls = TableRegistry::get('Markets.MarketStalls')->ofMarket((int)$application->market_id);
        $taken = [];
        foreach (TableRegistry::get('Markets.MarketApplications')->find('confirmed', ['market_id' => (int)$application->market_id])->andWhere(['MarketApplications.stall_id IS NOT' => null])->toArray() as $other) {
            if ((int)$other->id !== (int)$application->id) {
                $taken[(int)$other->stall_id] = true;
            }
        }
        $this->set([
            'application' => $application,
            'market' => TableRegistry::get('Markets.Markets')->find()->where(['Markets.id' => (int)$application->market_id])->first(),
            'stalls' => $stalls,
            'taken_stalls' => $taken,
            'flash' => $this->_takeFlash(),
        ]);

        return $this->_followInboxItem(MarketApplicationsTable::INBOX_TYPE, (int)$application->id, '/gestao/feiras/candidaturas/' . $application->id);
    }

/**
 * Gives the application a stall of its market (accepting it, which tells the
 * vendor) or takes it away (empty value).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Not a POST.
 */
    public function stall($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        $application = $this->_application((int)$id);
        $url = '/gestao/feiras/candidaturas/' . $application->id;
        $stallId = (int)$this->request->data('stall_id');
        if ($stallId === 0) {
            (new VendorApplications())->assignStall($application, null, (int)$this->getAuthUser()->id);
            $this->_putFlash('A candidatura ficou sem banca.');

            return $this->_redirectTo($url);
        }
        $stall = TableRegistry::get('Markets.MarketStalls')->find()
            ->where(['MarketStalls.id' => $stallId, 'MarketStalls.market_id' => (int)$application->market_id])
            ->first();
        if ($stall === null) {
            $this->_putFlash('Essa banca não é desta feira.');

            return $this->_redirectTo($url);
        }
        $taken = TableRegistry::get('Markets.MarketApplications')->exists([
            'MarketApplications.stall_id' => $stallId,
            'MarketApplications.id !=' => (int)$application->id,
        ]);
        if ($taken) {
            $this->_putFlash(sprintf('A banca %s já está atribuída a outra candidatura.', $stall->code));

            return $this->_redirectTo($url);
        }
        (new VendorApplications())->assignStall($application, $stallId, (int)$this->getAuthUser()->id);
        $this->_putFlash(sprintf('Banca %s atribuída. A candidatura ficou concluída e o feirante recebeu um email.', $stall->code));

        return $this->_redirectTo($url);
    }

/**
 * A confirmed application of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing, of another tenant or not confirmed.
 */
    private function _application(int $id): Entity {
        $application = TableRegistry::get('Markets.MarketApplications')->find('confirmed')->andWhere(['MarketApplications.id' => $id])->first();
        if ($application === null) {
            throw new NotFoundException('Candidatura não encontrada.');
        }

        return $application;
    }

}
