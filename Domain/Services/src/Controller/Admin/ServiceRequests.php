<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\FollowsInboxItem;
use App\Core\Inbox\Inbox;
use App\Core\Inbox\Model\Table\InboxItems;
use Domain\Services\Model\Table\ServiceRequests as ServiceRequestsTable;
use Domain\Services\Service\DocumentIssuer;
use Domain\Services\Service\OnlineRequests;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Services: a request in the management area (/gestao/servicos/pedidos/<id>).
 * The list is the inbox (type 'services'); here are the answers, the
 * witnesses, the documents, the checks made at the counter and the inbox's
 * follow-up form. The requests of a service with sensitive data need the
 * 'services/restricted' permission (the inbox's row carries it).
 */
class ServiceRequests extends App {

    use FollowsInboxItem;

/**
 * The service requests of the inbox.
 *
 * @return \Nata\Http\Response
 */
    public function index() {
        return $this->_redirectTo('/gestao/pedidos?tipo=servicos');
    }

/**
 * A request and its follow-up.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function view($id = null) {
        $request = $this->_serviceRequest((int)$id);
        $path = '/gestao/servicos/pedidos/' . $request->id;
        $users = $this->_userNames([(int)$request->identity_checked_by, (int)$request->witnesses_checked_by]);
        $service = TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$request->service_id])->first();
        $document = TableRegistry::get('Services.ServiceDocuments')->ofRequest((int)$request->id);
        $checks = $service === null ? [] : $this->_checks($request, $service, $users);
        $issueProblems = $service !== null && $service->issuesDocument() && $document === null ? (new DocumentIssuer())->problems($request, $service) : [];
        $missingCheck = $service === null ? null : OnlineRequests::missingCheck($request, $service);
        $this->set([
            'service_request' => $request,
            'service' => $service,
            'answers' => array_map(fn (array $answer): array => ['label' => $answer['label'], 'value' => self::_upperFirst((string)$answer['value'])], $request->answerList()),
            'document' => $document,
            'document_file' => $document === null || !$document->file_id ? null : TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$document->file_id])->first(),
            // The checks have their own sentence; these are the other reasons (signatory, text of the document).
            'issue_blocked' => $issueProblems !== [],
            'document_problems' => array_values(array_filter($issueProblems, fn (string $problem): bool => $problem !== $missingCheck)),
            'attachments' => TableRegistry::get('Services.ServiceRequestFiles')->filesOf((int)$request->id),
            'checks' => $checks,
            'checks_done' => count(array_filter($checks, fn (array $check): bool => $check['done_at'] !== null)),
            'checks_undoable' => (new OnlineRequests())->undoRefusal($request) === null,
            'flash' => $this->_takeFlash(),
        ]);

        return $this->_followInboxItem(ServiceRequestsTable::INBOX_TYPE, (int)$request->id, $path);
    }

/**
 * Undoes a check made at the counter (POST with CSRF), registered by mistake:
 * only before the document is issued and while the request is open.
 *
 * @param string|null $id Id.
 * @param string|null $check 'identidade' or 'testemunhas'.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function undoCheck($id = null, $check = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Anular» da página do pedido.');
        }
        $request = $this->_serviceRequest((int)$id);
        $this->_inboxItem(ServiceRequestsTable::INBOX_TYPE, (int)$request->id);
        $onlineRequests = new OnlineRequests();
        $refusal = $onlineRequests->undoRefusal($request);
        if ($refusal !== null) {
            $this->_putFlash($refusal);
        } else {
            $isIdentity = $check === 'identidade';
            $onlineRequests->undoCheck($request, $isIdentity ? 'identity' : 'witnesses', $this->getAuthUser());
            $this->_putFlash($isIdentity ? 'O registo da identidade foi anulado.' : 'O registo das testemunhas foi anulado.');
        }

        return $this->_redirectTo('/gestao/servicos/pedidos/' . $request->id);
    }

/**
 * Concludes a request (POST with CSRF): after the checks at the counter and,
 * for a service that issues a document, after issuing it. The fregues gets
 * the email of the new status (with the document's number and code).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function conclude($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Concluir pedido».');
        }
        $request = $this->_serviceRequest((int)$id);
        $item = $this->_inboxItem(ServiceRequestsTable::INBOX_TYPE, (int)$request->id);
        $refusal = $item->isOpen() ? OnlineRequests::refusal($item, InboxItems::DONE) : 'Este pedido já está fechado.';
        if ($refusal !== null) {
            $this->_putFlash($refusal);

            return $this->_redirectTo('/gestao/servicos/pedidos/' . $request->id);
        }
        $document = TableRegistry::get('Services.ServiceDocuments')->ofRequest((int)$request->id);
        if ($document !== null) {
            (new DocumentIssuer())->conclude($request, $document, $this->getAuthUser());
        } else {
            Inbox::setStatus($item, InboxItems::DONE, [], (int)$this->getAuthUser()->id);
        }
        $this->_putFlash('Pedido concluído. O freguês recebeu um email com o novo estado.');

        return $this->_redirectTo('/gestao/servicos/pedidos/' . $request->id);
    }

/**
 * The checks at the counter its service asks for: `key` (of the URL),
 * `title`, `help`, `done_at`, `done_by` (name or null).
 *
 * @param \Nata\ORM\Entity $request Request.
 * @param \Nata\ORM\Entity $service Its service.
 * @param array<int, string> $users Names of the accounts that checked.
 * @return array<int, array{key: string, title: string, help: string, done_at: mixed, done_by: string|null}>
 */
    private function _checks(Entity $request, Entity $service, array $users): array {
        $checks = [];
        if ($service->checksIdentityInPerson()) {
            $checks[] = [
                'key' => 'identidade',
                'title' => 'Identidade do freguês',
                'help' => 'Veja o documento de identificação do freguês ao balcão.',
                'done_at' => $request->identity_checked_at,
                'done_by' => $users[(int)$request->identity_checked_by] ?? null,
            ];
        }
        if ((int)$service->witnesses > 0) {
            $checks[] = [
                'key' => 'testemunhas',
                'title' => 'Testemunhas',
                'help' => $service->witnesses_registered ? 'Confirme a identidade das testemunhas e que estão recenseadas na freguesia.' : 'Confirme presencialmente a identidade das testemunhas.',
                'done_at' => $request->witnesses_checked_at,
                'done_by' => $users[(int)$request->witnesses_checked_by] ?? null,
            ];
        }

        return $checks;
    }

/**
 * A text with its first letter in upper case ("apresentar no centro de saúde"
 * → "Apresentar no centro de saúde").
 *
 * @param string $text Text.
 * @return string
 */
    private static function _upperFirst(string $text): string {
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }

/**
 * Records a check made at the counter (POST with CSRF): the identity of the
 * fregues or the witnesses.
 *
 * @param string|null $id Id.
 * @param string|null $check 'identidade' or 'testemunhas'.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function check($id = null, $check = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão da página do pedido.');
        }
        $request = $this->_serviceRequest((int)$id);
        $this->_inboxItem(ServiceRequestsTable::INBOX_TYPE, (int)$request->id);
        $isIdentity = $check === 'identidade';
        (new OnlineRequests())->recordCheck($request, $isIdentity ? 'identity' : 'witnesses', $this->getAuthUser());
        $this->_putFlash($isIdentity ? 'Identificação registada.' : 'Confirmação das testemunhas registada.');

        return $this->_redirectTo('/gestao/servicos/pedidos/' . $request->id);
    }

/**
 * Issues the document of a request of a service that issues one (POST with
 * CSRF); the request is then done and the fregues told.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function issue($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Emitir o documento».');
        }
        $request = $this->_serviceRequest((int)$id);
        $this->_inboxItem(ServiceRequestsTable::INBOX_TYPE, (int)$request->id);
        $service = TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$request->service_id])->first();
        $issuer = new DocumentIssuer();
        $problems = $service === null ? ['Serviço não encontrado.'] : $issuer->problems($request, $service);
        if ($problems !== []) {
            $this->_putFlash(implode(' ', $problems));

            return $this->_redirectTo('/gestao/servicos/pedidos/' . $request->id);
        }
        $document = $issuer->issue($request, $service, $this->getAuthUser());
        $this->_putFlash(sprintf('%s n.º %s emitido. Conclua o pedido para avisar o freguês por email.', $document->title, $document->reference()));

        return $this->_redirectTo('/gestao/servicos/pedidos/' . $request->id);
    }

/**
 * A confirmed request of the tenant (the inbox's row decides who sees it).
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing, of another tenant or not confirmed.
 */
    private function _serviceRequest(int $id): Entity {
        $request = TableRegistry::get('Services.ServiceRequests')->find('confirmed')->andWhere(['ServiceRequests.id' => $id])->first();
        if ($request === null) {
            throw new NotFoundException('Pedido não encontrado.');
        }

        return $request;
    }

/**
 * Names of some accounts: id => name.
 *
 * @param array<int, int> $ids Ids (0 is ignored).
 * @return array<int, string>
 */
    private function _userNames(array $ids): array {
        $ids = array_values(array_filter(array_unique($ids)));
        if ($ids === []) {
            return [];
        }
        $names = [];
        foreach (TableRegistry::get('Auth.Users')->find()->where(['Users.id IN' => $ids])->toArray() as $user) {
            $names[(int)$user->id] = (string)$user->name;
        }

        return $names;
    }

}
