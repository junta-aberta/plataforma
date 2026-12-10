<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Markets\Controller;

use App\Controller\App;
use App\Core\Calendar\BusinessDays;
use App\Core\Http\SubmissionLimit;
use App\Core\Inbox\Inbox;
use Markets\Model\Table\MarketApplications;
use Markets\Model\Table\Markets as MarketsTable;
use Markets\Service\VendorApplications;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Fairs and markets (/feiras): the published markets, each with its next
 * days, and the vendors' applications, sent without an account and confirmed
 * through the emailed link (like the contact form).
 */
class Markets extends App {

/**
 * Public actions (the Auth component denies every other one); CSRF for the forms.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'view', 'sent', 'follow']);

        return $result;
    }

/**
 * The published markets, with the next day of each.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Feiras e mercados');
        $markets = TableRegistry::get('Markets.Markets')->find('published')->toArray();
        $next = [];
        $ids = array_map(fn ($market) => (int)$market->id, $markets);
        foreach (TableRegistry::get('Markets.MarketDates')->find('upcoming', ['market_ids' => $ids])->toArray() as $date) {
            $next[(int)$date->market_id] ??= $date;
        }
        $this->set([
            'markets' => $markets,
            'next_dates' => $next,
            'today' => BusinessDays::today(),
        ]);
    }

/**
 * A market: what it is, its next days and, while applications are open, the
 * vendors' application form.
 *
 * @param string|null $slug Slug.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException Missing or not published.
 */
    public function view($slug = null) {
        $market = TableRegistry::get('Markets.Markets')->find('published')->andWhere(['Markets.slug' => (string)$slug])->first();
        if ($market === null) {
            throw new NotFoundException('Esta feira não existe ou já não está publicada.');
        }
        $this->_title((string)$market->name);
        $accepts = $market->acceptsApplications(BusinessDays::today());
        $this->set([
            'market' => $market,
            'dates' => TableRegistry::get('Markets.MarketDates')->find('upcoming', ['market_ids' => [(int)$market->id]])->limit(12)->toArray(),
            'accepts_applications' => $accepts,
        ]);
        if (!$accepts) {
            return null;
        }

        $this->response->header(['Cache-Control' => 'private, no-store']);
        $user = $this->getAuthUser();
        $defaults = $user === null ? [] : ['name' => (string)$user->name, 'email' => (string)$user->email];
        $form = $this->Form->get('Markets.MarketApplication/Main', ['action' => '/feiras/' . $market->slug, 'data' => $defaults]);
        if ($this->_trapsBot($form, 'markets.apply')) {
            return $this->_redirectTo('/feiras/enviada');
        }
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        if (!isset(MarketsTable::PRODUCTS[(string)$data['product']])) {
            $form->fieldError('product', 'Escolha o que vende.');

            return null;
        }
        $limits = (array)Configure::read('Markets.limitPerIp');
        if (!(new SubmissionLimit())->attempt('markets.apply', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Demasiadas candidaturas enviadas a partir desta ligação. Tente de novo mais tarde ou contacte a junta.');

            return null;
        }

        $result = (new VendorApplications())->submit($market, $data, $user?->email);
        if ($result['confirmed']) {
            $this->_putFlash(sprintf('Candidatura n.º %d enviada à junta. Enviámos-lhe um email com este link.', $result['application']->number));

            return $this->_redirectTo('/feiras/acompanhar/' . $result['token']);
        }

        return $this->_redirectTo('/feiras/enviada');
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
 * Follow-up page of an application (link of the email); a POST confirms it.
 *
 * @param string|null $token Token of the link.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException Unknown token.
 * @throws \MethodNotAllowedException A POST without the confirmation.
 */
    public function follow($token = null) {
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $token = (string)$token;
        $application = TableRegistry::get('Markets.MarketApplications')->byToken($token);
        if ($application === null) {
            throw new NotFoundException('Esta candidatura não existe ou o link está incompleto.');
        }

        if ($this->request->is('post')) {
            if ((string)$this->request->data('confirm') !== '1') {
                throw new MethodNotAllowedException('Pedido inválido.');
            }
            if ((new VendorApplications())->confirm($application, $token)) {
                $this->_putFlash(sprintf('Candidatura n.º %d confirmada: já chegou à junta.', $application->number));
            }

            return $this->_redirectTo('/feiras/acompanhar/' . $token);
        }

        $stall = null;
        if ($application->stall_id !== null) {
            $stall = TableRegistry::get('Markets.MarketStalls')->find()->where(['MarketStalls.id' => (int)$application->stall_id])->first();
        }
        $this->_title($application->reference());
        $this->set([
            'application' => $application,
            'market' => TableRegistry::get('Markets.Markets')->find()->where(['Markets.id' => (int)$application->market_id])->first(),
            'stall' => $stall,
            'inbox_item' => Inbox::forSource(MarketApplications::INBOX_TYPE, (int)$application->id),
            'flash' => $this->_takeFlash(),
        ]);

        return null;
    }

}
