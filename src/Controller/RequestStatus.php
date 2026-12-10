<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Auth\Email;
use App\Core\Http\SubmissionLimit;
use App\Core\Inbox\Inbox;
use App\Core\Inbox\InboxTypes;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * "Consultar um pedido" (/consultar-pedido): whoever made a request to the
 * junta (a service, a contact message, an issue...), with or without an
 * account, sees its status and the junta's messages with the follow-up code
 * of the emails and the email of the request. Limited per IP; a wrong code
 * and a wrong email get the same answer.
 */
class RequestStatus extends App {

/**
 * Lookups per IP and hour (a junta's own network shares one IP: generous).
 *
 * @var int
 */
    public const LIMIT_PER_IP = 20;

/**
 * Public action.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index']);

        return $result;
    }

/**
 * The form and, after a POST, the request it finds (a page, not AJAX).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Consultar um pedido');
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $this->set(['inbox_item' => null, 'not_found' => false, 'limited' => false]);
        $form = $this->Form->get('Inbox/Lookup', ['action' => Inbox::LOOKUP_PATH]);
        $form->ajax(false);
        if ($this->_trapsBot($form, 'inbox.lookup')) {
            $this->set('not_found', true);

            return;
        }
        if (!$form->isValid()) {
            return;
        }
        if (!(new SubmissionLimit())->attempt('inbox.lookup', $this->request->clientIp(), self::LIMIT_PER_IP, 3600)) {
            $this->set('limited', true);

            return;
        }

        $item = $this->_find((string)$form->data('code'), (string)$form->data('email'));
        if ($item === null) {
            $this->set('not_found', true);

            return;
        }
        $this->set([
            'inbox_item' => $item,
            'follow_code' => Inbox::followCode($item),
            'history' => Inbox::publicHistory($item),
        ]);
    }

/**
 * The request of a code, if the email is the one of the request (the email
 * given or the account's) and its type is on for the tenant.
 *
 * @param string $code Code as typed.
 * @param string $email Email as typed.
 * @return \Nata\ORM\Entity|null
 */
    private function _find(string $code, string $email): ?Entity {
        $item = TableRegistry::get('Inbox.InboxItems')->byFollowCode($code);
        if ($item === null || !isset(InboxTypes::enabled()[(string)$item->type])) {
            return null;
        }
        $typed = Email::normalize($email);
        $known = array_unique([Email::normalize((string)$item->email), Email::normalize(Inbox::recipient($item))]);

        return in_array($typed, $known, true) ? $item : null;
    }

}
