<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\FollowsInboxItem;
use Domain\Allotments\Model\Table\AllotmentApplications as AllotmentApplicationsTable;
use Domain\Allotments\Service\GardenApplications;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Applications to the community gardens: management
 * (/gestao/hortas/candidaturas). The list is the inbox (type 'allotments');
 * each confirmed application has its page here, with its place in the waiting
 * list, the plot (assign or release) and the inbox's follow-up form.
 */
class AllotmentApplications extends App {

    use FollowsInboxItem;

/**
 * The applications of the inbox.
 *
 * @return \Nata\Http\Response
 */
    public function index() {
        return $this->_redirectTo('/gestao/pedidos?tipo=hortas');
    }

/**
 * An application, its place or plot, and its follow-up.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function view($id = null) {
        $application = $this->_application((int)$id);
        $this->_title(sprintf('Candidatura n.º %d', $application->number));
        $applications = TableRegistry::get('Allotments.AllotmentApplications');
        $free = [];
        foreach (TableRegistry::get('Allotments.AllotmentPlots')->ofGarden((int)$application->garden_id) as $plot) {
            if ($applications->holderOf((int)$plot->id) === null) {
                $free[] = $plot;
            }
        }
        $plot = null;
        if ($application->plot_id !== null) {
            $plot = TableRegistry::get('Allotments.AllotmentPlots')->find()->where(['AllotmentPlots.id' => (int)$application->plot_id])->first();
        }
        $this->set([
            'application' => $application,
            'garden' => TableRegistry::get('Allotments.AllotmentGardens')->find()->where(['AllotmentGardens.id' => (int)$application->garden_id])->first(),
            'plot' => $plot,
            'free_plots' => $free,
            'position' => (new GardenApplications())->position($application),
            'flash' => $this->_takeFlash(),
        ]);

        return $this->_followInboxItem(AllotmentApplicationsTable::INBOX_TYPE, (int)$application->id, '/gestao/hortas/candidaturas/' . $application->id);
    }

/**
 * Gives a free plot of the garden to the application (POST).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Not a POST.
 */
    public function assign($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        $application = $this->_application((int)$id);
        $url = '/gestao/hortas/candidaturas/' . $application->id;
        if ($application->plot_id !== null) {
            $this->_putFlash('Esta candidatura já teve um talhão. Uma pessoa que volta à lista faz uma candidatura nova.');

            return $this->_redirectTo($url);
        }
        $plot = TableRegistry::get('Allotments.AllotmentPlots')->find()
            ->where(['AllotmentPlots.id' => (int)$this->request->data('plot_id'), 'AllotmentPlots.garden_id' => (int)$application->garden_id])
            ->first();
        if ($plot === null) {
            $this->_putFlash('Escolha um talhão desta horta.');

            return $this->_redirectTo($url);
        }
        if (TableRegistry::get('Allotments.AllotmentApplications')->holderOf((int)$plot->id) !== null) {
            $this->_putFlash(sprintf('O talhão %s está ocupado.', $plot->code));

            return $this->_redirectTo($url);
        }
        (new GardenApplications())->assignPlot($application, $plot);
        $this->_putFlash(sprintf('Talhão %s atribuído. A candidatura ficou concluída e a pessoa recebeu um email.', $plot->code));

        return $this->_redirectTo($url);
    }

/**
 * Releases the plot of the application (POST): the plot becomes free.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Not a POST.
 */
    public function release($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        $application = $this->_application((int)$id);
        if ($application->isHolding()) {
            (new GardenApplications())->release($application);
            $this->_putFlash('O talhão ficou livre. Atribua-o à primeira pessoa da lista de espera.');
        }

        return $this->_redirectTo('/gestao/hortas/' . $application->garden_id);
    }

/**
 * A confirmed application of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing, of another tenant or not confirmed.
 */
    private function _application(int $id): Entity {
        $application = TableRegistry::get('Allotments.AllotmentApplications')->find('confirmed')->andWhere(['AllotmentApplications.id' => $id])->first();
        if ($application === null) {
            throw new NotFoundException('Candidatura não encontrada.');
        }

        return $application;
    }

}
