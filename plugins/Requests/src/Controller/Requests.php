<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Requests\Controller;

use App\Controller\App;
use App\Core\Http\SubmissionLimit;
use App\Core\Inbox\Inbox;
use Requests\Model\Table\ContactRequests;
use Requests\Service\ContactMessages;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Contact, suggestions and complaints: the public form (/contacto). Anyone can
 * write, without an account; the message reaches the junta when the sender
 * confirms the email (the follow-up link of the email), as the issues do.
 */
class Requests extends App {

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
 * The contact form, with the junta's contacts.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $this->_title('Contacto');
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $user = $this->getAuthUser();
        $type = (string)$this->request->query('assunto');
        $defaults = ['type' => isset(((array)Configure::read('Requests.types'))[$type]) ? $type : 'question'];
        if ($user !== null) {
            $defaults += ['name' => (string)$user->name, 'email' => (string)$user->email];
        }
        $form = $this->Form->get('Requests.ContactRequest/Send', ['action' => '/contacto', 'data' => $defaults]);
        if ($this->_trapsBot($form, 'requests.send')) {
            return $this->_redirectTo('/contacto/enviado');
        }
        if (!$form->isValid()) {
            return null;
        }

        $data = (array)$form->data();
        if (!array_key_exists((string)$data['type'], (array)Configure::read('Requests.types'))) {
            $form->fieldError('type', 'Escolha o assunto.');

            return null;
        }
        $limits = (array)Configure::read('Requests.limitPerIp');
        if (!(new SubmissionLimit())->attempt('requests.send', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Demasiadas mensagens enviadas a partir desta ligação. Tente de novo mais tarde ou contacte a junta por telefone.');

            return null;
        }

        $result = (new ContactMessages())->send($data, $user?->email);
        if ($result['confirmed']) {
            $this->_putFlash(sprintf('Mensagem enviada à junta (pedido n.º %d). Enviámos-lhe um email com este link.', $result['request']->number));

            return $this->_redirectTo('/contacto/acompanhar/' . $result['token']);
        }

        return $this->_redirectTo('/contacto/enviado');
    }

/**
 * Page after sending without a confirmed email: "check your email".
 *
 * @return void
 */
    public function sent(): void {
        $this->_title('Confirme a mensagem');
    }

/**
 * Follow-up page of a message (link of the email); a POST confirms it.
 *
 * @param string|null $token Token of the link.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException Unknown token.
 * @throws \MethodNotAllowedException A POST without the confirmation.
 */
    public function follow($token = null) {
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $token = (string)$token;
        $request = TableRegistry::get('Requests.ContactRequests')->byToken($token);
        if ($request === null) {
            throw new NotFoundException('Este pedido não existe ou o link está incompleto.');
        }

        if ($this->request->is('post')) {
            if ((string)$this->request->data('confirm') !== '1') {
                throw new MethodNotAllowedException('Pedido inválido.');
            }
            if ((new ContactMessages())->confirm($request)) {
                $this->_putFlash(sprintf('Pedido n.º %d confirmado: já chegou à junta.', $request->number));
            }

            return $this->_redirectTo('/contacto/acompanhar/' . $token);
        }

        $this->_title(sprintf('Pedido n.º %d', $request->number));
        $this->set([
            'contact_request' => $request,
            'inbox_item' => Inbox::forSource(ContactRequests::INBOX_TYPE, (int)$request->id),
            'flash' => $this->_takeFlash(),
        ]);

        return null;
    }

}
