<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Allotments\Controller;

use App\Controller\App;
use App\Core\Http\SubmissionLimit;
use App\Core\Inbox\Inbox;
use App\Core\Streets\StreetList;
use Allotments\Model\Table\AllotmentApplications;
use Allotments\Service\GardenApplications;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Community gardens (/hortas): the published gardens (rules, watering
 * calendar, free plots and waiting list) and the application form, sent
 * without an account and confirmed through the emailed link.
 */
class Allotments extends App {

/**
 * Public actions (the Auth component denies every other one); CSRF for the forms.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'sent', 'follow']);

        return $result;
    }

/**
 * The gardens and, while one of them accepts applications, the form.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $this->_title('Hortas comunitárias');
        $gardens = TableRegistry::get('Allotments.AllotmentGardens')->find('published')->toArray();
        $plots = TableRegistry::get('Allotments.AllotmentPlots');
        $applications = TableRegistry::get('Allotments.AllotmentApplications');
        $service = new GardenApplications();
        $summary = [];
        $accepting = false;
        foreach ($gardens as $garden) {
            $total = $plots->find()->where(['AllotmentPlots.garden_id' => (int)$garden->id])->count();
            $taken = $applications->find('holding', ['garden_id' => (int)$garden->id])->count();
            $summary[(int)$garden->id] = ['plots' => $total, 'free' => max(0, $total - $taken), 'waiting' => count($service->waitingList((int)$garden->id)), 'watering' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$garden->watering) ?: [])))];
            $accepting = $accepting || (bool)$garden->applications_open;
        }
        $this->set([
            'gardens' => $gardens,
            'summary' => $summary,
            'accepting' => $accepting,
            'street_suggestions' => StreetList::suggestions(),
        ]);
        if (!$accepting) {
            return null;
        }

        $this->response->header(['Cache-Control' => 'private, no-store']);
        $user = $this->getAuthUser();
        $defaults = $user === null ? [] : ['name' => (string)$user->name, 'email' => (string)$user->email];
        $form = $this->Form->get('Allotments.AllotmentApplication/Main', ['action' => '/hortas', 'data' => $defaults]);
        if ($this->_trapsBot($form, 'allotments.apply')) {
            return $this->_redirectTo('/hortas/enviada');
        }
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        $garden = null;
        foreach ($gardens as $candidate) {
            if ((int)$candidate->id === (int)($data['garden_id'] ?? 0) && $candidate->applications_open) {
                $garden = $candidate;
            }
        }
        if ($garden === null) {
            $form->fieldError('garden_id', 'Escolha a horta.');

            return null;
        }
        $limits = (array)Configure::read('Allotments.limitPerIp');
        if (!(new SubmissionLimit())->attempt('allotments.apply', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Demasiadas candidaturas enviadas a partir desta ligação. Tente de novo mais tarde ou contacte a junta.');

            return null;
        }

        $result = $service->submit($garden, $data, $user?->email);
        if ($result['confirmed']) {
            $this->_putFlash(sprintf('Candidatura n.º %d enviada: está na lista de espera. Enviámos-lhe um email com este link.', $result['application']->number));

            return $this->_redirectTo('/hortas/acompanhar/' . $result['token']);
        }

        return $this->_redirectTo('/hortas/enviada');
    }

/**
 * Page after applying without a confirmed email: "check your email".
 *
 * @return void
 */
    public function sent(): void {
        $this->_title('Confirme a candidatura');
    }

/**
 * Follow-up page of an application (link of the email): its place in the
 * waiting list or its plot; a POST confirms it.
 *
 * @param string|null $token Token of the link.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException Unknown token.
 * @throws \MethodNotAllowedException A POST without the confirmation.
 */
    public function follow($token = null) {
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $token = (string)$token;
        $application = TableRegistry::get('Allotments.AllotmentApplications')->byToken($token);
        if ($application === null) {
            throw new NotFoundException('Esta candidatura não existe ou o link está incompleto.');
        }
        $service = new GardenApplications();

        if ($this->request->is('post')) {
            if ((string)$this->request->data('confirm') !== '1') {
                throw new MethodNotAllowedException('Pedido inválido.');
            }
            if ($service->confirm($application, $token)) {
                $this->_putFlash(sprintf('Candidatura n.º %d confirmada: está na lista de espera.', $application->number));
            }

            return $this->_redirectTo('/hortas/acompanhar/' . $token);
        }

        $plot = null;
        if ($application->plot_id !== null) {
            $plot = TableRegistry::get('Allotments.AllotmentPlots')->find()->where(['AllotmentPlots.id' => (int)$application->plot_id])->first();
        }
        $this->_title(sprintf('Candidatura n.º %d', $application->number));
        $this->set([
            'application' => $application,
            'garden' => TableRegistry::get('Allotments.AllotmentGardens')->find()->where(['AllotmentGardens.id' => (int)$application->garden_id])->first(),
            'plot' => $plot,
            'position' => $application->confirmed_at === null ? null : $service->position($application),
            'inbox_item' => Inbox::forSource(AllotmentApplications::INBOX_TYPE, (int)$application->id),
            'flash' => $this->_takeFlash(),
        ]);

        return null;
    }

}
