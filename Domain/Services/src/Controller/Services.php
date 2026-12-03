<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Controller;

use App\Controller\App;
use App\Core\Files\Uploads;
use App\Core\Http\SubmissionLimit;
use App\Core\Inbox\Inbox;
use App\Core\Streets\StreetList;
use Domain\Services\Form\ServiceRequest\Main as RequestForm;
use Domain\Services\Model\Table\ServiceRequests;
use Domain\Services\Service\OnlineRequests;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Services: the public catalog (/servicos), the page of each service and its
 * online request. A service with an identity check needs a fregues account
 * (whoever has none goes to the login and comes back); one without accepts a
 * confirmed email, like the contact form.
 */
class Services extends App {

/**
 * Public actions (the Auth component denies every other one); CSRF for the forms.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->loadComponent('Csrf');
        $this->Auth->allow(['index', 'view', 'apply', 'sent', 'follow', 'verify']);

        return $result;
    }

/**
 * The catalog: the published services, by title.
 *
 * @return void
 */
    public function index(): void {
        $documentsOnly = $this->request->query('tipo') === 'documentos';
        $query = TableRegistry::get('Services.Services')->find('published');
        if ($documentsOnly) {
            $query->andWhere(['Services.issues_document' => 1]);
        }
        $this->_title($documentsOnly ? 'Atestados e declarações' : 'Serviços');
        $this->set([
            'services' => $query->toArray(),
            'documents_only' => $documentsOnly,
            'auth_user_requests' => $this->getAuthUser() !== null,
        ]);
    }

/**
 * Page of a published service.
 *
 * @param string|null $slug Slug.
 * @return void
 */
    public function view($slug = null): void {
        $service = $this->_service((string)$slug);
        $this->_title((string)$service->title);
        $this->set(['service' => $service]);
    }

/**
 * Online request of a service (plain multipart POST, with documents).
 *
 * @param string|null $slug Slug.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException A service that cannot be requested online.
 */
    public function apply($slug = null) {
        $service = $this->_service((string)$slug);
        if (!$service->allowsOnline()) {
            throw new NotFoundException('Este serviço não se pede online.');
        }
        $user = $this->getAuthUser();
        if ($user === null && $service->requiresAccount()) {
            $this->request->getSession()->write('Auth.redirect', '/servicos/' . $service->slug . '/pedir');

            return $this->_redirectTo('/entrar');
        }
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $this->_title('Pedir: ' . $service->title);

        $fields = TableRegistry::get('Services.ServiceFields')->ofService((int)$service->id);
        $form = $this->Form->get('Services.ServiceRequest/Main', [
            'action' => '/servicos/' . $service->slug . '/pedir',
            'service' => $service,
            'fields' => $fields,
            'askContact' => $user === null,
            'data' => $user === null ? [] : ['name' => (string)$user->name],
        ]);
        $settings = (array)Configure::read('Services');
        $this->set([
            'service' => $service,
            'field_names' => array_map(fn ($field) => RequestForm::fieldName((string)$field->field_key), $fields),
            'witness_names' => $this->_witnessNames($service),
            'max_attachments' => (int)$settings['maxAttachments'],
            'max_attachment_megabytes' => intdiv((int)$settings['maxAttachmentBytes'], 1024 * 1024),
            'attachment_accept' => Uploads::acceptAttribute(Uploads::DOCUMENTS),
            'attachment_types' => Uploads::typeList(Uploads::DOCUMENTS),
            'attachment_error' => null,
            'street_suggestions' => StreetList::suggestions(),
        ]);
        if (!$form->isValid()) {
            return null;
        }

        $data = (array)$form->data();
        if (!$this->_checkAnswers($form, $fields, $data)) {
            return null;
        }
        $attachments = new Uploads('attachments', Uploads::DOCUMENTS, (int)$settings['maxAttachments'], (int)$settings['maxAttachmentBytes']);
        if ($attachments->error() !== null) {
            $this->set('attachment_error', $attachments->error());
            $form->formError('Veja o problema nos documentos.');

            return null;
        }
        $limits = $user === null ? (array)$settings['limitPerIp'] : (array)$settings['limitPerUser'];
        $limitKey = $user === null ? $this->request->clientIp() : 'user:' . $user->id;
        if (!(new SubmissionLimit())->attempt('services.request', $limitKey, (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Já fez muitos pedidos. Tente de novo mais tarde ou contacte a junta.');

            return null;
        }

        $result = (new OnlineRequests())->submit($service, $fields, $data, $attachments, $user);
        if ($user === null) {
            return $this->_redirectTo('/servicos/enviado');
        }
        $this->_putFlash(sprintf('Pedido n.º %d enviado. Vai receber um email quando o estado mudar.', $result['request']->number));

        return $this->_redirectTo('/servicos/pedidos/' . $result['request']->id);
    }

/**
 * Page after a request without an account: "confirm it in your email".
 *
 * @return void
 */
    public function sent(): void {
        $this->_title('Confirme o pedido');
    }

/**
 * The requests of the logged-in account.
 *
 * @return void
 */
    public function requests(): void {
        $this->_title('Os meus pedidos');
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $user = $this->getAuthUser();
        $requests = TableRegistry::get('Services.ServiceRequests')->find('ofUser', ['user_id' => (int)$user->id])->toArray();
        $statuses = [];
        foreach ($requests as $request) {
            $item = Inbox::forSource(ServiceRequests::INBOX_TYPE, (int)$request->id);
            $statuses[(int)$request->id] = $item === null ? null : ['status' => (string)$item->status, 'label' => $item->publicStatusLabel()];
        }
        $this->set([
            'requests' => $requests,
            'statuses' => $statuses,
            'service_titles' => $this->_serviceTitles($requests),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * A request of the logged-in account.
 *
 * @param string|null $id Id.
 * @return void
 * @throws \NotFoundException Missing or of another account.
 */
    public function request($id = null): void {
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $user = $this->getAuthUser();
        $request = TableRegistry::get('Services.ServiceRequests')->find()->where([
            'ServiceRequests.id' => (int)$id,
            'ServiceRequests.user_id' => (int)$user->id,
        ])->first();
        if ($request === null) {
            throw new NotFoundException('Pedido não encontrado.');
        }
        $this->_showRequest($request);
    }

/**
 * Follow-up page of a request without an account (link of the email); a POST
 * confirms it.
 *
 * @param string|null $token Token of the link.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException Unknown token.
 * @throws \MethodNotAllowedException A POST without the confirmation.
 */
    public function follow($token = null) {
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $token = (string)$token;
        $request = TableRegistry::get('Services.ServiceRequests')->byToken($token);
        if ($request === null) {
            throw new NotFoundException('Este pedido não existe ou o link está incompleto.');
        }
        if ($this->request->is('post')) {
            if ((string)$this->request->data('confirm') !== '1') {
                throw new MethodNotAllowedException('Pedido inválido.');
            }
            if ((new OnlineRequests())->confirm($request)) {
                $this->_putFlash(sprintf('Pedido n.º %d confirmado: já chegou à junta.', $request->number));
            }

            return $this->_redirectTo('/servicos/acompanhar/' . $token);
        }
        $this->_showRequest($request);

        return null;
    }

/**
 * Verification of a document issued by the junta, by its code (public):
 * /servicos/verificar, ?codigo=… or /servicos/verificar/<code> (QR code of
 * the PDF). Limited per IP.
 *
 * @param string|null $code Code from the path.
 * @return void
 */
    public function verify($code = null): void {
        $this->_title('Verificar um documento');
        $this->response->header(['X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $code = trim((string)($code ?? $this->request->query('codigo')));
        $document = null;
        if ($code !== '' && (new SubmissionLimit())->attempt('services.verify', $this->request->clientIp(), 60, 3600)) {
            $document = TableRegistry::get('Services.ServiceDocuments')->byVerificationCode($code);
        }
        $this->set(['code' => $code, 'document' => $document]);
    }

/**
 * Variables of the page of a request (account or follow-up link).
 *
 * @param \Nata\ORM\Entity $request Request.
 * @return void
 */
    private function _showRequest(Entity $request): void {
        $this->_title(sprintf('Pedido n.º %d', $request->number));
        $document = TableRegistry::get('Services.ServiceDocuments')->ofRequest((int)$request->id);
        $this->viewBuilder()->template('request');
        $this->set([
            'service_request' => $request,
            'service' => TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$request->service_id])->first(),
            'attachments' => TableRegistry::get('Services.ServiceRequestFiles')->filesOf((int)$request->id),
            'inbox_item' => Inbox::forSource(ServiceRequests::INBOX_TYPE, (int)$request->id),
            'document' => $document,
            'document_file' => $document === null || !$document->file_id || !$request->user_id ? null : TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$document->file_id])->first(),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * What the form's own validation does not check: numbers and the choices.
 *
 * @param \Nata\Form\Form $form Form (gets the errors).
 * @param array<int, \Nata\ORM\Entity> $fields Fields of the service.
 * @param array $data Data of the form.
 * @return bool True if valid.
 */
    private function _checkAnswers(Form $form, array $fields, array $data): bool {
        $valid = true;
        foreach ($fields as $field) {
            $name = RequestForm::fieldName((string)$field->field_key);
            $value = OnlineRequests::normalize((string)$field->type, $data[$name] ?? '');
            if ($value === '') {
                continue;
            }
            if ($field->type === 'number' && !preg_match('/^-?\d+([.,]\d+)?$/', $value)) {
                $form->fieldError($name, 'Escreva só um número.');
                $valid = false;
            }
            if ($field->type === 'choice' && !in_array($value, $field->choices(), true)) {
                $form->fieldError($name, 'Escolha uma das opções.');
                $valid = false;
            }
            if ($field->type === 'yes_no' && !in_array($value, ['Sim', 'Não'], true)) {
                $form->fieldError($name, 'Escolha sim ou não.');
                $valid = false;
            }
            if ($field->type === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                $form->fieldError($name, 'Escreva uma data válida.');
                $valid = false;
            }
        }

        return $valid;
    }

/**
 * Names of the elements of each witness, for the template.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @return array<int, array<int, string>> Witness number => element names.
 */
    private function _witnessNames(Entity $service): array {
        $names = [];
        for ($number = 1; $number <= (int)$service->witnesses; $number++) {
            $names[$number] = array_map(fn (string $key) => RequestForm::witnessName($number, $key), $service->witnessFieldKeys());
        }

        return $names;
    }

/**
 * Titles of the services of some requests: service id => title.
 *
 * @param array<int, \Nata\ORM\Entity> $requests Requests.
 * @return array<int, string>
 */
    private function _serviceTitles(array $requests): array {
        $ids = array_values(array_unique(array_map(fn ($request) => (int)$request->service_id, $requests)));
        if ($ids === []) {
            return [];
        }
        $titles = [];
        foreach (TableRegistry::get('Services.Services')->find()->where(['Services.id IN' => $ids])->toArray() as $service) {
            $titles[(int)$service->id] = (string)$service->title;
        }

        return $titles;
    }

/**
 * A published service of the tenant, by slug.
 *
 * @param string $slug Slug.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing, unpublished or of another tenant.
 */
    private function _service(string $slug): Entity {
        $service = TableRegistry::get('Services.Services')->find('published')->andWhere(['Services.slug' => $slug])->first();
        if ($service === null) {
            throw new NotFoundException('Serviço não encontrado.');
        }

        return $service;
    }

}
