<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Outages\Controller;

use App\Controller\App;
use App\Core\Http\SubmissionLimit;
use Outages\Service\OutageNotices;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Planned outages (/cortes): the ones not over yet and the subscription to
 * the email notices, confirmed (and cancelled) through the emailed link.
 */
class Outages extends App {

/**
 * Public actions (the Auth component denies every other one); CSRF for the forms.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'subscription']);

        return $result;
    }

/**
 * The outages not over yet and the subscription form.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $this->_title('Cortes de luz, água e outros');
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $this->set([
            'outages' => TableRegistry::get('Outages.Outages')->find('current')->toArray(),
            'flash' => $this->_takeFlash(),
        ]);
        $form = $this->Form->get('Outages.OutageSubscription/Main', ['action' => '/cortes']);
        if ($this->_trapsBot($form, 'outages.subscribe')) {
            $this->_putFlash('Enviámos-lhe um email com um link. Abra-o para confirmar a inscrição nos avisos.');

            return $this->_redirectTo('/cortes');
        }
        if (!$form->isValid()) {
            return null;
        }
        $limits = (array)Configure::read('Outages.limitPerIp');
        if (!(new SubmissionLimit())->attempt('outages.subscribe', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Demasiados pedidos a partir desta ligação. Tente de novo mais tarde.');

            return null;
        }
        (new OutageNotices())->subscribe((string)(((array)$form->data())['email'] ?? ''));
        $this->_putFlash('Enviámos-lhe um email com um link. Abra-o para confirmar a inscrição nos avisos.');

        return $this->_redirectTo('/cortes');
    }

/**
 * Link of the emails: confirms the subscription (POST confirm=1) or cancels
 * it (POST cancel=1).
 *
 * @param string|null $token Token of the link.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException Unknown token.
 * @throws \MethodNotAllowedException A POST without a known choice.
 */
    public function subscription($token = null) {
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $subscription = TableRegistry::get('Outages.OutageSubscriptions')->byToken((string)$token);
        if ($subscription === null) {
            throw new NotFoundException('Esta inscrição não existe ou o link já não é válido (cada email de aviso traz um link novo).');
        }
        if ($this->request->is('post')) {
            $notices = new OutageNotices();
            if ((string)$this->request->data('confirm') === '1') {
                $notices->confirm($subscription);
                $this->_putFlash('Inscrição confirmada: vai receber por email os avisos de cortes.');
            } elseif ((string)$this->request->data('cancel') === '1') {
                $notices->unsubscribe($subscription);
                $this->_putFlash('Inscrição cancelada: deixa de receber os avisos de cortes.');
            } else {
                throw new MethodNotAllowedException('Pedido inválido.');
            }

            return $this->_redirectTo('/cortes');
        }
        $this->_title('Avisos de cortes por email');
        $this->set('subscription', $subscription);

        return null;
    }

}
