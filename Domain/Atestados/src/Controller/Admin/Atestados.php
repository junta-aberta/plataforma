<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Atestados\Controller\Admin;

use App\Controller\Admin\App;
use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Features\Features;
use App\Core\Files\Uploads;
use App\Core\Tenancy\TenantContext;
use Domain\Atestados\Model\Table\AtestadoRequests;
use Domain\Atestados\Service\AtestadoPdf;
use Domain\Atestados\Service\AtestadoService;
use ForbiddenException;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Atestados: management (/gestao/atestados).
 *
 * The requests hold personal data (NIF, household, income): a management role
 * is not enough, every action needs the module's permission
 * (Permissions 'atestados'/'manage', given to each user and audited). The
 * signatory's settings are only for a junta admin with that permission.
 */
class Atestados extends App {

/**
 * Module and permission required.
 *
 * @var array{0: string, 1: string}
 */
    public const PERMISSION = ['atestados', 'manage'];

/**
 * Filters of the list: key of the query string => [label, status].
 *
 * @var array<string, array{0: string, 1: string}>
 */
    public const FILTERS = [
        'por-tratar' => ['Por tratar', AtestadoRequests::SUBMITTED],
        'emitidos' => ['Emitidos', AtestadoRequests::ISSUED],
        'recusados' => ['Recusados', AtestadoRequests::REJECTED],
    ];

/**
 * The module's permission, on top of the management role.
 *
 * @return mixed
 * @throws \ForbiddenException Without the permission.
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $user = $this->getAuthUser();
        if ($user !== null && !Permissions::has((int)$user->id, ...self::PERMISSION)) {
            throw new ForbiddenException('Não tem permissão para tratar atestados. Peça-a ao administrador da junta.');
        }

        return $result;
    }

/**
 * List of the requests, by filter (default: waiting).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Atestados');
        $filter = (string)$this->request->query('estado');
        if (!isset(self::FILTERS[$filter])) {
            $filter = 'por-tratar';
        }
        $query = TableRegistry::get('Atestados.AtestadoRequests')->find('withStatus', ['status' => self::FILTERS[$filter][1]]);
        $this->paginate = ['limit' => 20, 'maxLimit' => 20, 'whitelist' => ['page']];
        $rows = $this->paginate($query)->toArray();
        $pagination = $this->_pagination('AtestadoRequests');
        $pagination['query'] = 'estado=' . $filter;

        $this->set([
            'rows' => $rows,
            'pagination' => $pagination,
            'filters' => self::FILTERS,
            'filter' => $filter,
            'flash' => $this->_takeFlash(),
            'is_admin' => $this->_isJuntaAdmin(),
            'has_signatory' => AtestadoPdf::settings()['signatory_name'] !== '',
        ]);
    }

/**
 * A request: data, documents, and the issue and refuse actions.
 *
 * @param string|null $id Id.
 * @return void
 */
    public function view($id = null): void {
        $request = $this->_request((int)$id);
        $this->Form->get('Atestados.AtestadoRequest/Reject', ['action' => '/gestao/atestados/' . $request->id . '/recusar']);
        $this->_setViewVars($request);
    }

/**
 * Variables of the request's page (also when a refusal comes back with an error).
 *
 * @param \Nata\ORM\Entity $request Request.
 * @return void
 */
    private function _setViewVars(Entity $request): void {
        $this->_title($request->typeLabel());
        $pdf = $request->file_id ? TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$request->file_id])->first() : null;
        $applicant = TableRegistry::get('Auth.Users')->find()->where(['Users.id' => (int)$request->user_id])->first();
        $this->set([
            'atestado' => $request,
            'applicant' => $applicant,
            'attachments' => TableRegistry::get('Atestados.AtestadoAttachments')->filesOf((int)$request->id),
            'pdf' => $pdf,
            'flash' => $this->_takeFlash(),
            'has_signatory' => AtestadoPdf::settings()['signatory_name'] !== '',
        ]);
    }

/**
 * Issues a request (POST with CSRF).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function issue($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Emitir».');
        }
        $request = $this->_request((int)$id);
        if ($request->status !== AtestadoRequests::SUBMITTED) {
            $this->_putFlash('Este pedido já foi tratado.');

            return $this->_redirectTo('/gestao/atestados/' . $request->id);
        }
        if (AtestadoPdf::settings()['signatory_name'] === '') {
            $this->_putFlash('Antes de emitir, o administrador da junta tem de definir quem assina os atestados.');

            return $this->_redirectTo('/gestao/atestados/' . $request->id);
        }
        $issued = (new AtestadoService())->issue($request, $this->getAuthUser());
        $this->_putFlash(sprintf('Atestado n.º %s emitido. O freguês foi avisado por email.', $issued->reference()));

        return $this->_redirectTo('/gestao/atestados/' . $request->id);
    }

/**
 * Refuses a request, with the reason (form on the request's page).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function reject($id = null) {
        $request = $this->_request((int)$id);
        if ($request->status !== AtestadoRequests::SUBMITTED) {
            $this->_putFlash('Este pedido já foi tratado.');

            return $this->_redirectTo('/gestao/atestados/' . $request->id);
        }
        $form = $this->Form->get('Atestados.AtestadoRequest/Reject', ['action' => '/gestao/atestados/' . $request->id . '/recusar']);
        if (!$form->isValid()) {
            $this->_setViewVars($request);
            $this->viewBuilder()->template('view');

            return null;
        }
        (new AtestadoService())->reject($request, $this->getAuthUser(), (string)$form->data('reason'));
        $this->_putFlash('Pedido recusado. O freguês foi avisado por email.');

        return $this->_redirectTo('/gestao/atestados/' . $request->id);
    }

/**
 * Signatory of the atestados: name, role and scanned signature (junta admin).
 *
 * @return \Nata\Http\Response|null
 * @throws \ForbiddenException Not a junta admin.
 */
    public function settings() {
        if (!$this->_isJuntaAdmin()) {
            throw new ForbiddenException('Só o administrador da junta pode mudar quem assina os atestados.');
        }
        $this->_title('Assinatura dos atestados');
        $current = AtestadoPdf::settings();
        $form = $this->Form->get('Atestados.Settings/Main', ['action' => '/gestao/atestados/configuracao', 'data' => [
            'signatory_name' => $current['signatory_name'],
            'signatory_role' => (string)(Features::config('atestados')['signatory_role'] ?? ''),
        ]]);
        $this->set([
            'has_signature' => $current['signature_file_id'] !== null,
            'signature_error' => null,
            'signature_accept' => Uploads::acceptAttribute(['image/png' => 'png', 'image/jpeg' => 'jpg']),
        ]);
        if (!$form->isValid()) {
            return null;
        }

        $signature = new Uploads('signature', ['image/png' => 'png', 'image/jpeg' => 'jpg'], 1, 2 * 1024 * 1024);
        if ($signature->error() !== null) {
            $this->set('signature_error', $signature->error());
            $form->formError('Veja o problema na assinatura.');

            return null;
        }
        $config = Features::config('atestados');
        $config['signatory_name'] = trim((string)$form->data('signatory_name'));
        $config['signatory_role'] = trim((string)$form->data('signatory_role'));
        if ($signature->count() > 0) {
            $config['signature_file_id'] = (int)$signature->store('atestados_signature')[0]->id;
        }
        Features::set('atestados', Features::enabled('atestados'), $config);
        AuditLogger::event('atestados.settings_changed', Actor::user($this->getAuthUser()), TenantContext::id(), 'Signatory of the atestados changed', [
            'signature_changed' => $signature->count() > 0,
        ]);
        $this->_putFlash('Assinatura dos atestados guardada.');

        return $this->_redirectTo('/gestao/atestados');
    }

/**
 * A request of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of another tenant.
 */
    private function _request(int $id): Entity {
        $request = TableRegistry::get('Atestados.AtestadoRequests')->find()->where(['AtestadoRequests.id' => $id])->first();
        if ($request === null) {
            throw new NotFoundException('Pedido não encontrado.');
        }

        return $request;
    }

/**
 * Whether the user is a junta admin.
 *
 * @return bool
 */
    private function _isJuntaAdmin(): bool {
        $user = $this->getAuthUser();

        return $user !== null && in_array(Roles::JUNTA_ADMIN, Roles::forUser((int)$user->id), true);
    }

}
