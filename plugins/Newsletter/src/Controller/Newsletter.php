<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Newsletter\Controller;

use App\Controller\App;
use App\Core\Http\SubmissionLimit;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use Newsletter\Model\Table\NewsletterSubscribers;
use Newsletter\Service\Mailings;
use NotFoundException;

/**
 * The alerts and the newsletter by email: the page to subscribe
 * (/subscrever: the email and a switch for each list) and the page of the
 * link of the emails (/subscrever/<token>), which confirms the subscription,
 * changes the switches, leaves one list (?sair=alertas|newsletter, the link
 * at the end of each email) or cancels everything. Changes are always a POST.
 */
class Newsletter extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'subscriber']);

        return $result;
    }

/**
 * The page to subscribe.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $this->_title('Receber por email');
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $form = $this->Form->get('Newsletter.Subscriber/Main', [
            'action' => '/subscrever',
            'data' => ['alerts' => '1', 'newsletter' => '1'],
        ]);
        $sentMessage = 'Enviámos-lhe um email com um link. Abra-o para confirmar a inscrição.';
        if ($this->_trapsBot($form, 'newsletter.subscribe')) {
            $this->_putFlash($sentMessage);

            return $this->_redirectTo('/subscrever');
        }
        if ($form->isValid()) {
            $data = (array)$form->data();
            $lists = self::_lists($data);
            $limits = (array)Configure::read('Newsletter.limitPerIp');
            if ($lists === []) {
                $form->formError('Ligue pelo menos uma das opções: os alertas ou a newsletter.');
            } elseif (!(new SubmissionLimit())->attempt('newsletter.subscribe', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
                $form->formError('Demasiados pedidos a partir desta ligação. Tente de novo mais tarde.');
            } else {
                (new Mailings())->subscribe((string)($data['email'] ?? ''), $lists);
                $this->_putFlash($sentMessage);

                return $this->_redirectTo('/subscrever');
            }
        }
        $this->set('flash', $this->_takeFlash());

        return null;
    }

/**
 * Link of the emails: confirms the subscription (POST confirm=1), changes
 * the switches (the form), leaves a list (POST leave=<slug>) or cancels it
 * (POST cancel=1).
 *
 * @param string|null $token Token of the link.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException Unknown token.
 * @throws \MethodNotAllowedException A POST without a known choice.
 */
    public function subscriber($token = null) {
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $token = (string)$token;
        $subscriber = TableRegistry::get('Newsletter.NewsletterSubscribers')->byToken($token);
        if ($subscriber === null) {
            throw new NotFoundException('Esta inscrição não existe ou o link já não é válido (o email mais recente traz um link novo).');
        }
        $mailings = new Mailings();
        $path = '/subscrever/' . $token;
        $form = $this->Form->get('Newsletter.Subscriber/Main', [
            'action' => $path,
            'manage' => true,
            'data' => ['alerts' => (string)(int)$subscriber->alerts, 'newsletter' => (string)(int)$subscriber->newsletter],
        ]);
        if ($subscriber->confirmed_at !== null && $form->isValid()) {
            if ($mailings->changeLists($subscriber, self::_lists((array)$form->data()))) {
                $this->_putFlash('Escolha guardada.');

                return $this->_redirectTo($path);
            }
            $this->_putFlash('Inscrição cancelada: deixa de receber os alertas e a newsletter.');

            return $this->_redirectTo('/subscrever');
        }
        if ($this->request->is('post') && !$this->request->data('subscriber__main')) {
            return $this->_choice($subscriber, $mailings, $path);
        }
        $leave = NewsletterSubscribers::listBySlug((string)$this->request->query('sair'));
        $this->_title('Receber por email');
        $this->set([
            'subscriber' => $subscriber,
            'leave' => $leave !== null && (int)$subscriber->get($leave) === 1 ? $leave : null,
            'lists' => NewsletterSubscribers::LISTS,
            'flash' => $this->_takeFlash(),
        ]);

        return null;
    }

/**
 * The buttons of the page of the link: confirm, leave a list, cancel.
 *
 * @param \Nata\ORM\Entity $subscriber Subscriber.
 * @param \Newsletter\Service\Mailings $mailings Service.
 * @param string $path Address of the page.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Unknown choice.
 */
    private function _choice($subscriber, Mailings $mailings, string $path) {
        if ((string)$this->request->data('confirm') === '1') {
            $mailings->confirm($subscriber);
            $this->_putFlash(sprintf('Inscrição confirmada: vai receber %s por email.', $subscriber->listsSentence()));

            return $this->_redirectTo($path);
        }
        $leave = NewsletterSubscribers::listBySlug((string)$this->request->data('leave'));
        if ($leave !== null) {
            $lists = array_values(array_diff($subscriber->lists(), [$leave]));
            $label = $leave === 'alerts' ? 'os alertas' : 'a newsletter';
            if ($mailings->changeLists($subscriber, $lists)) {
                $this->_putFlash(sprintf('Deixa de receber %s.', $label));

                return $this->_redirectTo($path);
            }
            $this->_putFlash(sprintf('Deixa de receber %s. Não recebia mais nada: a inscrição foi apagada.', $label));

            return $this->_redirectTo('/subscrever');
        }
        if ((string)$this->request->data('cancel') === '1') {
            $mailings->unsubscribe($subscriber);
            $this->_putFlash('Inscrição cancelada: deixa de receber os alertas e a newsletter.');

            return $this->_redirectTo('/subscrever');
        }
        throw new MethodNotAllowedException('Pedido inválido.');
    }

/**
 * The lists switched on in a form's data.
 *
 * @param array $data Data.
 * @return array<int, string>
 */
    private static function _lists(array $data): array {
        $lists = [];
        foreach (array_keys(NewsletterSubscribers::LISTS) as $list) {
            $value = $data[$list] ?? '0';
            if (is_array($value) ? in_array('1', array_map('strval', $value), true) : (string)$value === '1') {
                $lists[] = $list;
            }
        }

        return $lists;
    }

}
