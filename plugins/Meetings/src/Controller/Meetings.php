<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Meetings\Controller;

use App\Controller\App;
use App\Core\Http\SubmissionLimit;
use App\View\Helper\Content;
use Meetings\Model\Table\Meetings as MeetingsTable;
use Meetings\Service\MeetingNotices;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Meetings and sessions: the public calendar (/reunioes), the upcoming ones
 * and, below, the past ones (paginated), optionally of one orgao
 * (?orgao=executivo|assembleia), with the subscription to the email notices
 * (MeetingNotices), and the page of each one with its agenda and documents.
 */
class Meetings extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'view', 'subscription']);

        return $result;
    }

/**
 * The calendar: upcoming (all) and past (10 per page), and the
 * subscription to the email notices.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $this->_title('Reuniões e sessões');
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $form = $this->Form->get('Meetings.MeetingSubscription/Main', [
            'action' => '/reunioes#avisos',
            'data' => ['orgaos' => array_keys(MeetingsTable::ORGAOS)],
        ]);
        $sentMessage = 'Enviámos-lhe um email com um link. Abra-o para confirmar a inscrição nos avisos das reuniões.';
        if ($this->_trapsBot($form, 'meetings.subscribe')) {
            $this->_putFlash($sentMessage);

            return $this->_redirectTo('/reunioes#avisos');
        }
        if ($form->isValid()) {
            $data = (array)$form->data();
            $limits = (array)Configure::read('Meetings.limitPerIp');
            if (!(new SubmissionLimit())->attempt('meetings.subscribe', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
                $form->formError('Demasiados pedidos a partir desta ligação. Tente de novo mais tarde.');
            } else {
                (new MeetingNotices())->subscribe((string)($data['email'] ?? ''), array_map('strval', (array)($data['orgaos'] ?? [])));
                $this->_putFlash($sentMessage);

                return $this->_redirectTo('/reunioes#avisos');
            }
        }
        $this->set('flash', $this->_takeFlash());
        $orgao = (string)$this->request->query('orgao');
        $orgao = isset(MeetingsTable::ORGAOS[$orgao]) ? $orgao : '';
        $table = TableRegistry::get('Meetings.Meetings');
        $upcoming = $table->find('upcoming');
        $past = $table->find('past');
        if ($orgao !== '') {
            $upcoming->andWhere(['Meetings.orgao' => $orgao]);
            $past->andWhere(['Meetings.orgao' => $orgao]);
        }
        $upcoming = $upcoming->toArray();
        $past = $this->_paginatePublic($past);
        $pagination = $this->_pagination('Meetings');
        $pagination['query'] = $orgao === '' ? '' : http_build_query(['orgao' => $orgao]);
        $this->set([
            'pagination' => $pagination,
            'orgao' => $orgao,
            'orgaos' => MeetingsTable::ORGAOS,
            'upcoming' => $upcoming,
            'past' => $past,
            'documents' => TableRegistry::get('Meetings.MeetingFiles')->ofMeetings(array_map(fn ($meeting) => (int)$meeting->id, array_merge($upcoming, $past))),
        ]);

        return null;
    }

/**
 * Link of the emails of the notices: confirms the subscription (POST
 * confirm=1), changes the orgaos (the form) or cancels it (POST cancel=1).
 *
 * @param string|null $token Token of the link.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException Unknown token.
 * @throws \MethodNotAllowedException A POST without a known choice.
 */
    public function subscription($token = null) {
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $token = (string)$token;
        $subscription = TableRegistry::get('Meetings.MeetingSubscriptions')->byToken($token);
        if ($subscription === null) {
            throw new NotFoundException('Esta inscrição não existe ou o link já não é válido (o email de aviso mais recente traz um link novo).');
        }
        $notices = new MeetingNotices();
        $path = '/reunioes/avisos/' . $token;
        $form = $this->Form->get('Meetings.MeetingSubscription/Main', [
            'action' => $path,
            'manage' => true,
            'data' => ['orgaos' => $subscription->orgaoList()],
        ]);
        if ($subscription->confirmed_at !== null && $form->isValid()) {
            $notices->changeOrgaos($subscription, array_map('strval', (array)(((array)$form->data())['orgaos'] ?? [])));
            $this->_putFlash('Escolha guardada.');

            return $this->_redirectTo($path);
        }
        if ($this->request->is('post') && !$this->request->data('meeting_subscription__main')) {
            if ((string)$this->request->data('confirm') === '1') {
                $notices->confirm($subscription);
                $this->_putFlash('Inscrição confirmada: vai receber por email os avisos das reuniões.');

                return $this->_redirectTo($path);
            }
            if ((string)$this->request->data('cancel') === '1') {
                $notices->unsubscribe($subscription);
                $this->_putFlash('Inscrição cancelada: deixa de receber os avisos das reuniões.');

                return $this->_redirectTo('/reunioes');
            }
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        $this->_title('Avisos das reuniões por email');
        $this->set([
            'subscription' => $subscription,
            'flash' => $this->_takeFlash(),
        ]);

        return null;
    }

/**
 * A published meeting (also after it happened: its minutes stay there).
 *
 * @param string|null $id Id.
 * @return void
 * @throws \NotFoundException Unknown or not published.
 */
    public function view($id = null): void {
        $meeting = TableRegistry::get('Meetings.Meetings')->find('published')->andWhere(['Meetings.id' => (int)$id])->first();
        if ($meeting === null) {
            throw new NotFoundException('Reunião não encontrada.');
        }
        $this->_title(sprintf('%s, %s', $meeting->title(), Content::format($meeting->starts_at, 'date')));
        $this->_openGraph([
            'title' => $meeting->title(),
            'description' => sprintf('%s, %s.', Content::format($meeting->starts_at, 'datetime'), $meeting->place),
        ]);
        $this->set([
            'meeting' => $meeting,
            'documents' => TableRegistry::get('Meetings.MeetingFiles')->ofMeetings([(int)$meeting->id])[(int)$meeting->id] ?? [],
        ]);
    }

}
