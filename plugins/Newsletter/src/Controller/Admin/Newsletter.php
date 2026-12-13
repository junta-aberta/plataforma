<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Newsletter\Controller\Admin;

use App\Controller\Admin\App;
use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Auth\Roles;
use App\Core\Tenancy\TenantContext;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Newsletter\Model\Table\NewsletterIssues;
use Newsletter\Service\Mailings;
use NotFoundException;

/**
 * Alerts and newsletter: management (/gestao/newsletter). How many are
 * subscribed to each list, what was sent (the alerts and the weekly
 * newsletter go by themselves) and the messages of the junta to the
 * subscribers: written, seen, sent first to who writes them («Enviar um
 * teste») and then sent, by the executivo or the administrator of the junta;
 * a staff account sends them for review. A message sent never changes; its
 * sending is in the audit log, with who and to how many.
 */
class Newsletter extends App {

/**
 * Issues per page of the list.
 *
 * @var int
 */
    private const PER_PAGE = 20;

/**
 * Sets the address of the section for the templates.
 *
 * @return void
 */
    public function beforeRender() {
        parent::beforeRender();
        $this->set("content_url", "/gestao/newsletter");
    }

/**
 * The counts and the issues, the newest first.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Alertas e newsletter');
        $subscribers = TableRegistry::get('Newsletter.NewsletterSubscribers');
        $query = TableRegistry::get('Newsletter.NewsletterIssues')->find()
            ->order(['NewsletterIssues.id' => 'DESC']);
        $this->paginate = ['limit' => self::PER_PAGE, 'maxLimit' => self::PER_PAGE, 'whitelist' => ['page']];
        $issues = $this->paginate($query)->toArray();
        $unconfirmed = $subscribers->find()->where(['NewsletterSubscribers.confirmed_at IS' => null])->count();
        $this->set([
            'issues' => $issues,
            'pagination' => $this->_pagination('NewsletterIssues'),
            'counts' => [
                'alerts' => $subscribers->find('ofList', ['list' => 'alerts'])->count(),
                'newsletter' => $subscribers->find('ofList', ['list' => 'newsletter'])->count(),
                'unconfirmed' => $unconfirmed,
            ],
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * New message of the junta.
 *
 * @return \Nata\Http\Response|null
 */
    public function add() {
        return $this->_edit(null);
    }

/**
 * Edit a message not sent yet.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function edit($id = null) {
        return $this->_edit($this->_issue($id));
    }

/**
 * An issue: the email as the subscribers get it and, for a message not sent
 * yet, what can be done with it.
 *
 * @param string|null $id Id.
 * @return void
 */
    public function view($id = null): void {
        $issue = $this->_issue($id);
        $this->_title((string)$issue->subject);
        $this->set([
            'issue' => $issue,
            'paragraphs' => array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', (string)$issue->body) ?: []))),
            'can_send' => $this->_canSend(),
            'recipients' => TableRegistry::get('Newsletter.NewsletterSubscribers')->find('ofList', ['list' => (string)$issue->list])->count(),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * Sends a message to the account of who is writing it (POST).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Not a POST, or already sent.
 */
    public function test($id = null) {
        $issue = $this->_issue($id);
        if (!$this->request->is('post') || !$issue->isEditable()) {
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        $account = $this->getAuthUser();
        $this->_putFlash((new Mailings())->sendTest($issue, $account)
            ? sprintf('Enviámos o teste para %s.', (string)$account->email)
            : 'O teste não foi enviado. Tente de novo mais tarde.');

        return $this->_redirectTo('/gestao/newsletter/' . (int)$issue->id);
    }

/**
 * Sends a message to everyone on its list (POST): the executivo and the
 * administrator of the junta queue it; a staff account sends it for review.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Not a POST, or already sent.
 */
    public function send($id = null) {
        $issue = $this->_issue($id);
        if (!$this->request->is('post') || !$issue->isEditable()) {
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        $account = $this->getAuthUser();
        if (!$this->_canSend()) {
            TableRegistry::get('Newsletter.NewsletterIssues')->updateAll(['status' => NewsletterIssues::STATUS_PENDING], ['id' => (int)$issue->id]);
            $this->_putFlash('Mensagem enviada para revisão: o executivo ou o administrador da junta enviam-na aos inscritos.');

            return $this->_redirectTo('/gestao/newsletter/' . (int)$issue->id);
        }
        $recipients = TableRegistry::get('Newsletter.NewsletterSubscribers')->find('ofList', ['list' => (string)$issue->list])->count();
        (new Mailings())->queue($issue, (int)$account->id);
        AuditLogger::event('newsletter.message_sent', Actor::user($account), TenantContext::id(), 'Message sent to the subscribers', [
            'issue_id' => (int)$issue->id,
            'list' => (string)$issue->list,
            'recipients' => $recipients,
        ]);
        $this->_putFlash(sprintf('A mensagem vai ser enviada a %s nos próximos minutos.', $recipients === 1 ? '1 inscrito' : $recipients . ' inscritos'));

        return $this->_redirectTo('/gestao/newsletter/' . (int)$issue->id);
    }

/**
 * Deletes a message not sent yet (confirmation, then POST).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 * @throws \MethodNotAllowedException Already sent.
 */
    public function delete($id = null) {
        $issue = $this->_issue($id);
        if (!$issue->isEditable()) {
            throw new MethodNotAllowedException('Uma mensagem enviada não se apaga.');
        }
        if ($this->request->is('post')) {
            TableRegistry::get('Newsletter.NewsletterIssues')->deleteAll(['id' => (int)$issue->id]);
            $this->_putFlash('Mensagem apagada.');

            return $this->_redirectTo('/gestao/newsletter');
        }
        $this->_title('Apagar mensagem');
        $this->set('issue', $issue);

        return null;
    }

/**
 * The form of a message (new or not sent yet); saved, it opens its page.
 *
 * @param \Nata\ORM\Entity|null $issue Message (null: a new one).
 * @return \Nata\Http\Response|null
 * @throws \MethodNotAllowedException Already sent.
 */
    private function _edit(?Entity $issue) {
        if ($issue !== null && !$issue->isEditable()) {
            throw new MethodNotAllowedException('Uma mensagem enviada não se muda.');
        }
        $this->_title($issue === null ? 'Nova mensagem aos inscritos' : 'Editar mensagem');
        $this->viewBuilder()->template('edit');
        $form = $this->Form->get('Newsletter.Message/Main', [
            'data' => $issue === null ? ['list' => 'newsletter'] : ['list' => (string)$issue->list, 'subject' => (string)$issue->subject, 'body' => (string)$issue->body, 'url' => (string)$issue->url],
        ]);
        if ($form->isValid()) {
            $data = (array)$form->data();
            $url = trim((string)($data['url'] ?? ''));
            if ($url !== '' && !preg_match('#^/[^/\s][^\s]*$|^/$#', $url)) {
                $form->fieldError('url', 'Escreva o endereço de uma página deste site, começado por /, como /noticias.');

                return null;
            }
            $values = [
                'list' => in_array((string)($data['list'] ?? ''), ['alerts', 'newsletter'], true) ? (string)$data['list'] : 'newsletter',
                'subject' => trim((string)$data['subject']),
                'body' => trim((string)$data['body']),
                'url' => $url === '' ? null : $url,
            ];
            $table = TableRegistry::get('Newsletter.NewsletterIssues');
            if ($issue === null) {
                $issue = $table->save($values + ['kind' => 'message', 'status' => NewsletterIssues::STATUS_DRAFT, 'author_id' => (int)$this->getAuthUser()->id]);
            } else {
                $table->updateAll($values, ['id' => (int)$issue->id]);
            }
            $this->_putFlash('Mensagem guardada. Veja como fica, envie um teste para si e, por fim, envie-a.');

            return $this->_redirectTo('/gestao/newsletter/' . (int)$issue->id);
        }
        $this->set('issue', $issue);

        return null;
    }

/**
 * An issue of the freguesia.
 *
 * @param mixed $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Unknown.
 */
    private function _issue($id): Entity {
        $issue = TableRegistry::get('Newsletter.NewsletterIssues')->find()->where(['NewsletterIssues.id' => (int)$id])->first();
        if ($issue === null) {
            throw new NotFoundException('Mensagem não encontrada.');
        }

        return $issue;
    }

/**
 * Whether the account sends to the subscribers (executivo or administrator
 * of the junta); staff sends for review.
 *
 * @return bool
 */
    private function _canSend(): bool {
        $user = $this->getAuthUser();

        return $user !== null && array_intersect([Roles::EXECUTIVO, Roles::JUNTA_ADMIN], Roles::forUser((int)$user->id)) !== [];
    }

}
