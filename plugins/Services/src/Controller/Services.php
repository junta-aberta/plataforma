<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Controller;

use App\Controller\App;
use App\Core\Navigation\PublicMenu;
use App\Core\Files\Uploads;
use App\Core\Http\FormSteps;
use App\Core\Http\SubmissionLimit;
use App\Core\Inbox\Inbox;
use App\Core\Streets\StreetList;
use Services\Form\ServiceRequest\Main as RequestForm;
use Services\Model\Table\ServiceRequests;
use Services\Service\OnlineRequests;
use Services\Service\RequestSteps;
use DateTimeImmutable;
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
            'section_entries' => $documentsOnly ? [] : PublicMenu::sectionEntries('services', (string)$this->request->here),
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
 * Online request of a service: one page for a short service, otherwise one
 * page per step (RequestSteps), with the answers waiting in the session until
 * the last step sends them.
 *
 * @param string|null $slug Slug.
 * @param string|null $step Step (RequestSteps), for a request in steps.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException A service that cannot be requested online, or an unknown step.
 */
    public function apply($slug = null, $step = null) {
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

        $fields = TableRegistry::get('Services.ServiceFields')->ofService((int)$service->id);
        $steps = RequestSteps::of($service, $fields);
        if ($steps !== []) {
            return $this->_applyStep($service, $fields, $user, $steps, $step === null ? null : (string)$step);
        }
        if ($step !== null) {
            throw new NotFoundException('Este serviço pede-se numa só página.');
        }
        $this->_title('Pedir: ' . $service->title);

        $form = $this->Form->get('Services.ServiceRequest/Main', [
            'action' => '/servicos/' . $service->slug . '/pedir',
            'service' => $service,
            'fields' => $fields,
            'askContact' => $user === null,
            'data' => $user === null ? [] : ['name' => (string)$user->name],
        ]);
        if ($this->_trapsBot($form, 'services.request')) {
            return $this->_redirectTo('/servicos/enviado');
        }
        $this->set([
            'service' => $service,
            'field_names' => $this->_fieldNames($fields),
            'witness_names' => $this->_witnessNames($service),
            'street_suggestions' => StreetList::suggestions(),
        ]);
        if (!$form->isValid()) {
            return null;
        }

        $data = (array)$form->data();
        if (!$this->_checkAnswers($form, $service, $fields, $data)) {
            return null;
        }

        return $this->_send($form, $service, $fields, $data, $user);
    }

/**
 * A step of a request in steps. Without a step, the first one; a step whose
 * earlier steps are not done sends the person back to the first missing one.
 * Each step saves its answers in the session and goes to the next (or back to
 * the review, `?rever=1`); the review shows everything, with "Alterar" for
 * each part, takes the documents and sends the request.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param array<int, \Nata\ORM\Entity> $fields Fields of the service.
 * @param \Nata\ORM\Entity|null $user Logged-in account.
 * @param array<string, string> $steps Steps (RequestSteps::of()).
 * @param string|null $step Step asked for.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException An unknown step.
 */
    private function _applyStep(Entity $service, array $fields, ?Entity $user, array $steps, ?string $step) {
        $basePath = '/servicos/' . $service->slug . '/pedir';
        if ($step === null) {
            return $this->_redirectTo($basePath . '/' . array_key_first($steps));
        }
        if (!isset($steps[$step])) {
            throw new NotFoundException('Este passo não existe neste pedido.');
        }
        $session = $this->request->getSession();
        $draft = RequestSteps::draft($session, $service, $user === null ? null : (int)$user->id);
        if ($step === RequestSteps::REVIEW && isset($steps[RequestSteps::QUESTIONS]) && $this->_missingRequired($fields, $draft['data'])) {
            RequestSteps::reopen($session, $service, $draft, RequestSteps::QUESTIONS);
            $draft = RequestSteps::draft($session, $service, $user === null ? null : (int)$user->id);
        }
        $missing = RequestSteps::firstMissing($steps, $draft, $step);
        if ($missing !== null) {
            return $this->_redirectTo($basePath . '/' . $missing);
        }

        $keys = array_keys($steps);
        $position = (int)array_search($step, $keys, true);
        $toReview = $step !== RequestSteps::REVIEW && (string)$this->request->query('rever') === '1';
        $this->_title(sprintf('Passo %d de %d: %s – Pedir: %s', $position + 1, count($steps), $steps[$step], $service->title));

        $defaults = $user === null ? [] : ['name' => (string)$user->name];
        $form = $this->Form->get('Services.ServiceRequest/Main', [
            'action' => $basePath . '/' . $step . ($toReview ? '?rever=1' : ''),
            'service' => $service,
            'fields' => $fields,
            'askContact' => $user === null,
            'step' => $step,
            'data' => $draft['data'] + $defaults,
        ]);
        if ($step === RequestSteps::REVIEW && $this->_trapsBot($form, 'services.request')) {
            return $this->_redirectTo('/servicos/enviado');
        }
        $fieldNames = $this->_fieldNames($fields);
        $witnessNames = $this->_witnessNames($service);
        $this->viewBuilder()->template('apply_step');
        $this->set([
            'service' => $service,
            'steps' => $steps,
            'step' => $step,
            'step_number' => $position + 1,
            'back_url' => $toReview ? $basePath . '/' . RequestSteps::REVIEW : ($position === 0 ? '/servicos/' . $service->slug : $basePath . '/' . $keys[$position - 1]),
            'back_label' => $toReview ? 'Voltar a rever o pedido' : ($position === 0 ? (string)$service->title : 'Voltar'),
            'step_items' => FormSteps::items($steps, $step, $draft['done']),
            'to_review' => $toReview,
            'field_names' => $fieldNames,
            'witness_names' => $witnessNames,
            'needs' => $step === RequestSteps::CONTACT ? $this->_needs($service) : [],
            'review_documents' => $step === RequestSteps::REVIEW ? $service->documentsFor(array_column(OnlineRequests::answers($fields, $draft['data']), 'value')) : [],
            'summary' => $step === RequestSteps::REVIEW ? $this->_summary($service, $fields, $steps, $draft['data'], $user === null) : [],
            'street_suggestions' => StreetList::suggestions(),
        ]);
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();

        if ($step !== RequestSteps::REVIEW) {
            if (!$this->_checkAnswers($form, $service, $fields, $data)) {
                return null;
            }
            $names = match ($step) {
                RequestSteps::CONTACT => $user === null ? ['name', 'email', 'phone'] : ['name', 'phone'],
                RequestSteps::QUESTIONS => $fieldNames,
                default => array_merge([], ...array_values($witnessNames)),
            };
            RequestSteps::saveStep($session, $service, $draft, $step, RequestSteps::answers($data, $names));
            $next = $toReview ? RequestSteps::REVIEW : $keys[$position + 1];

            return $this->_redirectTo($basePath . '/' . $next);
        }

        $response = $this->_send($form, $service, $fields, $draft['data'], $user);
        if ($response !== null) {
            RequestSteps::clear($session, $service);
        }

        return $response;
    }

/**
 * Sends a request whose answers are valid: the documents of the form, the
 * limit per IP or account, then the request (OnlineRequests::submit()).
 *
 * @param \Nata\Form\Form $form Form (with the documents; gets the errors).
 * @param \Nata\ORM\Entity $service Service.
 * @param array<int, \Nata\ORM\Entity> $fields Fields of the service.
 * @param array $data Answers.
 * @param \Nata\ORM\Entity|null $user Logged-in account.
 * @return \Nata\Http\Response|null The redirect, or null with an error on the form.
 */
    private function _send(Form $form, Entity $service, array $fields, array $data, ?Entity $user) {
        $settings = (array)Configure::read('Services');
        $attachments = Uploads::fromForm($form, 'attachments', Uploads::DOCUMENTS, (int)$settings['maxAttachments'], (int)$settings['maxAttachmentBytes']);
        if ($attachments->error() !== null) {
            $form->fieldError('attachments', (string)$attachments->error());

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
            $statuses[(int)$request->id] = $item === null ? null : ['tone' => $item->statusTone(), 'label' => $item->publicStatusLabel()];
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
        $item = Inbox::forSource(ServiceRequests::INBOX_TYPE, (int)$request->id);
        $this->viewBuilder()->template('request');
        $this->set([
            'service_request' => $request,
            'service' => TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$request->service_id])->first(),
            'attachments' => TableRegistry::get('Services.ServiceRequestFiles')->filesOf((int)$request->id),
            'inbox_item' => $item,
            'follow_code' => $item === null ? null : Inbox::followCode($item),
            'lookup_path' => Inbox::LOOKUP_PATH,
            'document' => $document,
            'document_file' => $document === null || !$document->file_id || !$request->user_id ? null : TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$document->file_id])->first(),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * What the form's own validation does not check: numbers, the choices and
 * the questions of one case that apply to these answers.
 *
 * @param \Nata\Form\Form $form Form (gets the errors).
 * @param \Nata\ORM\Entity $service Service (the choices of its fee categories and exemptions).
 * @param array<int, \Nata\ORM\Entity> $fields Fields of the service.
 * @param array $data Data of the form.
 * @return bool True if valid.
 */
    private function _checkAnswers(Form $form, Entity $service, array $fields, array $data): bool {
        $valid = true;
        foreach ($fields as $field) {
            $name = RequestForm::fieldName((string)$field->field_key);
            $value = OnlineRequests::normalize((string)$field->type, $data[$name] ?? '');
            if (!$field->appliesTo($data)) {
                continue;
            }
            if ($value === '') {
                if ($field->required && $field->isConditional()) {
                    $form->fieldError($name, sprintf('Responda a esta pergunta: respondeu «%s».', $field->condition_value));
                    $valid = false;
                }
                continue;
            }
            if ($field->type === 'number' && !preg_match('/^-?\d+([.,]\d+)?$/', $value)) {
                $form->fieldError($name, 'Escreva só um número.');
                $valid = false;
            }
            if (in_array($field->type, ['choice', 'fee_category', 'exemption'], true) && !in_array($value, $field->choices($service), true)) {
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
 * Element names of the fields of a service.
 *
 * @param array<int, \Nata\ORM\Entity> $fields Fields.
 * @return array<int, string>
 */
    private function _fieldNames(array $fields): array {
        return array_map(fn ($field) => RequestForm::fieldName((string)$field->field_key), $fields);
    }

/**
 * Whether a required question has no answer in a draft (the junta added one
 * while the person was filling in the request).
 *
 * @param array<int, \Nata\ORM\Entity> $fields Fields of the service.
 * @param array<string, string> $data Answers of the draft.
 * @return bool
 */
    private function _missingRequired(array $fields, array $data): bool {
        foreach ($fields as $field) {
            if ($field->required && $field->appliesTo($data) && trim((string)($data[RequestForm::fieldName((string)$field->field_key)] ?? '')) === '') {
                return true;
            }
        }

        return false;
    }

/**
 * What the person needs to have at hand, said on the first step so nobody
 * finds out halfway through: the documents and the data of the witnesses.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @return array<int, string>
 */
    private function _needs(Entity $service): array {
        $needs = $service->requiredDocumentList();
        $witnesses = (int)$service->witnesses;
        if ($witnesses > 0) {
            $labels = array_map(fn (string $key) => mb_strtolower(ServiceRequests::WITNESS_FIELDS[$key]), $service->witnessFieldKeys());
            $needs[] = sprintf(
                '%s (%s)',
                $witnesses === 1 ? 'Os dados de uma testemunha' : sprintf('Os dados de %d testemunhas', $witnesses),
                implode(', ', $labels)
            );
        }

        return $needs;
    }

/**
 * What the review shows, part by part: the step to change it, a title and
 * label => value rows (an empty optional answer says so).
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param array<int, \Nata\ORM\Entity> $fields Fields of the service.
 * @param array<string, string> $steps Steps.
 * @param array<string, string> $data Answers of the draft.
 * @param bool $askContact Whether the email was asked.
 * @return array<int, array{step: string, title: string, rows: array<int, array{label: string, value: string}>}>
 */
    private function _summary(Entity $service, array $fields, array $steps, array $data, bool $askContact): array {
        $notGiven = 'Não indicado';
        $contact = [['label' => 'Nome completo', 'value' => (string)($data['name'] ?? '')]];
        if ($askContact) {
            $contact[] = ['label' => 'Email', 'value' => (string)($data['email'] ?? '')];
        }
        $contact[] = ['label' => 'Telefone', 'value' => ($data['phone'] ?? '') !== '' ? (string)$data['phone'] : $notGiven];
        $parts = [['step' => RequestSteps::CONTACT, 'title' => $steps[RequestSteps::CONTACT], 'rows' => $contact]];

        if (isset($steps[RequestSteps::QUESTIONS])) {
            $rows = [];
            foreach ($fields as $field) {
                if (!$field->appliesTo($data)) {
                    continue;
                }
                $value = OnlineRequests::normalize((string)$field->type, $data[RequestForm::fieldName((string)$field->field_key)] ?? '');
                if ($value !== '' && $field->type === 'date') {
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    $value = $date === false ? $value : $date->format('d/m/Y');
                }
                $rows[] = ['label' => (string)$field->label, 'value' => $value === '' ? $notGiven : $value];
            }
            $parts[] = ['step' => RequestSteps::QUESTIONS, 'title' => $steps[RequestSteps::QUESTIONS], 'rows' => $rows];
        }

        for ($number = 1; $number <= (int)$service->witnesses; $number++) {
            $rows = [];
            foreach ($service->witnessFieldKeys() as $key) {
                $rows[] = ['label' => ServiceRequests::WITNESS_FIELDS[$key], 'value' => (string)($data[RequestForm::witnessName($number, $key)] ?? '')];
            }
            $parts[] = [
                'step' => RequestSteps::WITNESSES,
                'title' => (int)$service->witnesses === 1 ? 'Testemunha' : sprintf('Testemunha %d', $number),
                'rows' => $rows,
            ];
        }

        return $parts;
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
