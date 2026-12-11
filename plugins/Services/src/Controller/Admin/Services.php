<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Content\Slugs;
use App\Core\Features\Features;
use App\Core\Files\Uploads;
use App\Core\Tenancy\TenantContext;
use Services\Model\Entity\Service;
use Services\Model\Table\ServiceDocuments;
use Services\Model\Table\ServiceFields;
use Services\Model\Table\ServiceRequests;
use Services\Model\Table\Services as ServicesTable;
use Services\Service\DocumentPdf;
use Services\Service\ServiceTemplates;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Services: the catalog in the management area (/gestao/servicos). A service
 * and the fields of its online form are made here, without code; any
 * management role.
 */
class Services extends App {

    use ManagesContent;

/**
 * List of the services.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
        $this->set([
            'available_templates' => ServiceTemplates::available(),
            'is_admin' => $this->_isJuntaAdmin(),
            'has_signatory' => DocumentPdf::settings()['signatory_name'] !== '',
        ]);
    }

/**
 * New service.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Ready-made services (ServiceTemplates): the list of those not used yet; a
 * POST with `template` adds that one, hidden, and opens its page to review it.
 *
 * @return \Nata\Http\Response|null
 */
    public function templates() {
        $available = ServiceTemplates::available();
        if ($this->request->is('post')) {
            $key = (string)$this->request->data('template');
            if (!isset($available[$key])) {
                $this->_putFlash('Este modelo já foi usado ou não existe.');

                return $this->_redirectTo('/gestao/servicos/modelos');
            }
            $service = ServiceTemplates::create($key);
            $this->_putFlash(sprintf('Serviço «%s» criado a partir do modelo. Ainda não está no site: reveja-o e, em «Editar», marque «Visível no site».', $service->title));

            return $this->_redirectTo('/gestao/servicos/' . $service->id);
        }
        $this->_title('Serviços prontos a usar');
        $this->set(['templates' => $available, 'flash' => $this->_takeFlash()]);

        return null;
    }

/**
 * Edit a service.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Page of a service: its configuration and the fields of its online form.
 *
 * @param string|null $id Id.
 * @return void
 */
    public function view($id = null): void {
        $service = $this->_contentRow(TableRegistry::get('Services.Services'), (int)$id);
        $this->_title((string)$service->title);
        $fields = TableRegistry::get('Services.ServiceFields')->ofService((int)$service->id);
        $this->set([
            'service' => $service,
            'fields' => $fields,
            'unknown_placeholders' => $service->issuesDocument() ? $service->unknownPlaceholders(array_map(fn ($field) => (string)$field->field_key, $fields)) : [],
            'document_placeholders' => Service::DOCUMENT_PLACEHOLDERS,
            'witness_labels' => implode(', ', array_map(fn (string $key) => ServiceRequests::WITNESS_FIELDS[$key], $service->witnessFieldKeys())),
            'conditions' => $this->_conditionTexts($service, $fields),
            'template_note' => $service->template ? (ServiceTemplates::all()[(string)$service->template]['note'] ?? null) : null,
            'request_count' => TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.service_id' => (int)$service->id])->count(),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * Delete a service: only one without requests (the others are unpublished).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        $service = $this->_contentRow(TableRegistry::get('Services.Services'), (int)$id);
        if (TableRegistry::get('Services.ServiceRequests')->exists(['ServiceRequests.service_id' => (int)$service->id])) {
            $this->_putFlash('Este serviço já tem pedidos e não pode ser apagado. Para o tirar do site, edite-o e desmarque «Visível no site».');

            return $this->_redirectTo('/gestao/servicos/' . $service->id);
        }

        return $this->_contentDelete((int)$service->id);
    }

/**
 * New field of a service's form.
 *
 * @param string|null $serviceId Service.
 * @return \Nata\Http\Response|null
 */
    public function addField($serviceId = null) {
        $service = $this->_contentRow(TableRegistry::get('Services.Services'), (int)$serviceId);

        return $this->_editField($service, TableRegistry::get('Services.ServiceFields')->newEntity(['type' => 'text', 'required' => 1]));
    }

/**
 * Edit a field.
 *
 * @param string|null $id Field.
 * @return \Nata\Http\Response|null
 */
    public function editField($id = null) {
        $field = $this->_field((int)$id);

        return $this->_editField($this->_contentRow(TableRegistry::get('Services.Services'), (int)$field->service_id), $field);
    }

/**
 * Delete a field: GET shows the confirmation, POST (with the CSRF token)
 * deletes. The answers of the requests already made keep it.
 *
 * @param string|null $id Field.
 * @return \Nata\Http\Response|null
 */
    public function deleteField($id = null) {
        $field = $this->_field((int)$id);
        $serviceUrl = '/gestao/servicos/' . $field->service_id;
        if (!$this->request->is('post')) {
            $this->_title('Apagar pergunta');
            $this->viewBuilder()->template('delete_field');
            $this->set(['field' => $field, 'service_url' => $serviceUrl]);

            return null;
        }
        $fields = TableRegistry::get('Services.ServiceFields');
        $fields->delete($field);
        // The questions that depended on it are asked always again.
        $fields->updateAll(['condition_key' => null, 'condition_value' => null], ['service_id' => (int)$field->service_id, 'condition_key' => (string)$field->field_key]);
        $this->_putFlash('Pergunta apagada.');

        return $this->_redirectTo($serviceUrl);
    }

/**
 * Moves a field one place up or down (POST with CSRF).
 *
 * @param string|null $id Field.
 * @param string|null $direction 'subir' or 'descer'.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function moveField($id = null, $direction = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use os botões da lista.');
        }
        $field = $this->_field((int)$id);
        TableRegistry::get('Services.ServiceFields')->move((int)$field->service_id, (int)$field->id, $direction === 'subir' ? -1 : 1);

        return $this->_redirectTo('/gestao/servicos/' . $field->service_id);
    }

/**
 * Signatory of the documents (atestados, declarações): name, role and the
 * scanned signature (junta admin; plain multipart POST).
 *
 * @return \Nata\Http\Response|null
 */
    public function signature() {
        $admin = $this->_requireJuntaAdmin();
        $this->_title('Assinatura dos documentos');
        $current = DocumentPdf::settings();
        $form = $this->Form->get('Services.Signature/Main', ['action' => '/gestao/servicos/assinatura', 'data' => [
            'signatory_name' => $current['signatory_name'],
            'signatory_role' => (string)(Features::config('services')['signatory_role'] ?? ''),
        ]]);
        if ($current['signature_file_id'] !== null) {
            $form->currentUpload('signature', ['name' => 'assinatura guardada'], 'Escolher outra assinatura');
        }
        if (!$form->isValid()) {
            return null;
        }

        $signature = Uploads::fromForm($form, 'signature', ServiceDocuments::SIGNATURE_TYPES, 1, ServiceDocuments::SIGNATURE_MAX_BYTES);
        if ($signature->error() !== null) {
            $form->fieldError('signature', (string)$signature->error());

            return null;
        }
        $config = Features::config('services');
        $config['signatory_name'] = trim((string)$form->data('signatory_name'));
        $config['signatory_role'] = trim((string)$form->data('signatory_role'));
        if ($signature->count() > 0) {
            $config['signature_file_id'] = (int)$signature->store(ServiceDocuments::SIGNATURE_CATEGORY)[0]->id;
        }
        Features::set('services', Features::enabled('services'), $config);
        AuditLogger::event('services.signature_changed', Actor::user($admin), TenantContext::id(), 'Signatory of the documents changed', [
            'signature_changed' => $signature->count() > 0,
        ]);
        $this->_putFlash('Assinatura dos documentos guardada.');

        return $this->_redirectTo('/gestao/servicos');
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Services.Services',
            'form' => 'Services.Service/Main',
            'url' => '/gestao/servicos',
            'order' => ['Services.title' => 'ASC'],
            'titles' => [
                'index' => 'Serviços',
                'add' => 'Novo serviço',
                'edit' => 'Editar serviço',
                'delete' => 'Apagar serviço',
            ],
            'messages' => [
                'saved' => 'Serviço guardado.',
                'deleted' => 'Serviço apagado.',
                'notFound' => 'Serviço não encontrado.',
            ],
            'defaults' => [
                'request_mode' => ServicesTable::MODE_BOTH,
                'identity_check' => ServicesTable::IDENTITY_IN_PERSON,
                'witnesses' => 0,
                'handled_in' => ServicesTable::HANDLED_PLATFORM,
                'published' => 1,
            ],
        ];
    }

/**
 * The witness data as the values of the multiple checkbox.
 *
 * @param \Nata\ORM\Entity $entity Service.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $keys = $entity->witnessFieldKeys();
        $entity->set('witness_fields', array_values(array_diff($keys, ['name'])));
    }

/**
 * Errors that the form does not check.
 *
 * @param \Nata\ORM\Entity $entity Service.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = [];
        $days = trim((string)$entity->get('response_days'));
        if ($days !== '' && (!ctype_digit($days) || (int)$days < 1 || (int)$days > 365)) {
            $errors['response_days'] = 'Escreva um número de dias entre 1 e 365, ou deixe em branco.';
        }
        if (!isset(ServicesTable::REQUEST_MODES[(string)$entity->get('request_mode')])) {
            $errors['request_mode'] = 'Escolha como se pede.';
        }
        if (!isset(ServicesTable::IDENTITY_CHECKS[(string)$entity->get('identity_check')])) {
            $errors['identity_check'] = 'Escolha a verificação de identidade.';
        }
        if (!in_array((string)$entity->get('witnesses'), ['0', '1', '2', '3'], true)) {
            $errors['witnesses'] = 'Escolha o número de testemunhas.';
        }
        if (!isset(ServicesTable::HANDLED_IN[(string)$entity->get('handled_in')])) {
            $errors['handled_in'] = 'Escolha onde é tratado.';
        }
        if (self::checked($entity->get('issues_document'))) {
            if ((string)$entity->get('identity_check') === ServicesTable::IDENTITY_NONE) {
                $errors['issues_document'] = 'Um serviço que emite documento exige conta de freguês: escolha a identificação presencial.';
            }
            if (trim((string)$entity->get('document_text')) === '') {
                $errors['document_text'] = 'Escreva o texto do documento.';
            }
        }
        $months = trim((string)$entity->get('retention_months'));
        if ($months !== '' && (!ctype_digit($months) || (int)$months < 1 || (int)$months > 600)) {
            $errors['retention_months'] = 'Escreva um número de meses entre 1 e 600, ou deixe em branco.';
        }
        if ($entity->get('handled_in') === ServicesTable::HANDLED_EXTERNAL && trim((string)$entity->get('external_system')) === '') {
            $errors['external_system'] = 'Indique o sistema onde o serviço é tratado.';
        }
        $missingAmount = false;
        foreach (Service::parseFeeTable((string)$entity->get('fee_table')) as $row) {
            if ($row['label'] === '') {
                $errors['fee_table'] = 'Cada linha começa pelo nome da categoria.';
                break;
            }
            if ($row['amount'] === null) {
                $missingAmount = true;
            } elseif (Service::feeAmount($row['amount']) === null) {
                $errors['fee_table'] = sprintf('O valor de «%s» tem de ser um valor em euros, como 5,00.', $row['label']);
                break;
            }
        }
        if (!isset($errors['fee_table']) && $missingAmount && self::checked($entity->get('published'))) {
            $errors['fee_table'] = 'Escreva o valor de cada categoria antes de publicar o serviço.';
        }

        return $errors;
    }

/**
 * Slug of a new service (an existing one keeps its address), empty values as
 * null, the witness data as a list (a JSON column).
 *
 * @param \Nata\ORM\Entity $entity Service.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        if ($entity->isNew()) {
            $slug = Slugs::unique($table, (string)$entity->get('title'));
            if (in_array($slug, ServicesTable::RESERVED_SLUGS, true)) {
                $slug = Slugs::unique($table, $entity->get('title') . ' servico');
            }
            $entity->set('slug', $slug);
        }
        foreach (['description', 'required_documents', 'attendance', 'fee', 'external_system', 'document_title', 'document_text'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
        $feeLines = array_map(
            fn (array $row) => $row['amount'] === null ? $row['label'] . ';' : $row['label'] . '; ' . Service::feeAmount($row['amount']),
            Service::parseFeeTable((string)$entity->get('fee_table'))
        );
        $entity->set('fee_table', $feeLines === [] ? null : implode("\n", $feeLines));
        $exemptions = Service::lines((string)$entity->get('exemptions'));
        $entity->set('exemptions', $exemptions === [] ? null : implode("\n", $exemptions));
        if ($entity->get('handled_in') !== ServicesTable::HANDLED_EXTERNAL) {
            $entity->set('external_system', null);
        }
        $days = trim((string)$entity->get('response_days'));
        $entity->set('response_days', $days === '' ? null : (int)$days);
        $months = trim((string)$entity->get('retention_months'));
        $entity->set('retention_months', $months === '' ? null : (int)$months);
        $entity->set('witnesses', (int)$entity->get('witnesses'));
        $witnessFields = array_values(array_intersect(array_keys(ServiceRequests::WITNESS_FIELDS), array_map('strval', (array)$entity->get('witness_fields'))));
        $entity->set('witness_fields', array_values(array_diff($witnessFields, ['name'])));
        $entity->set('witnesses_registered', (int)(bool)self::checked($entity->get('witnesses_registered')));
        $entity->set('restricted', (int)(bool)self::checked($entity->get('restricted')));
        $entity->set('issues_document', (int)(bool)self::checked($entity->get('issues_document')));
        $entity->set('published', (int)(bool)self::checked($entity->get('published')));
    }

/**
 * After saving, the service's page (where its form is made).
 *
 * @param \Nata\ORM\Entity $entity Service.
 * @return string
 */
    protected function _afterContentSaveUrl(Entity $entity): string {
        return '/gestao/servicos/' . $entity->id;
    }

/**
 * Whether a single checkbox came checked ("1", 1, true or ["1"]).
 *
 * @param mixed $value Value.
 * @return bool
 */
    public static function checked(mixed $value): bool {
        if (is_array($value)) {
            return in_array('1', array_map('strval', $value), true);
        }

        return (string)$value === '1' || $value === true;
    }

/**
 * Create or edit page of a field.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param \Nata\ORM\Entity $field Field (new or loaded).
 * @return \Nata\Http\Response|null
 */
    private function _editField(Entity $service, Entity $field) {
        $serviceUrl = '/gestao/servicos/' . $service->id;
        $this->_title($field->isNew() ? 'Nova pergunta' : 'Editar pergunta');
        $this->set(['service' => $service, 'field' => $field, 'service_url' => $serviceUrl]);
        $this->viewBuilder()->template('field');

        $conditions = $this->_conditionOptions($service, $field);
        if ($field->isConditional()) {
            $field->set('condition', $field->condition_key . '=' . $field->condition_value);
        }
        $form = $this->Form->get('Services.ServiceField/Main', ['data' => $field, 'conditions' => $conditions]);
        if (!$form->isValid()) {
            return null;
        }
        if (!isset(ServiceFields::TYPES[(string)$field->get('type')])) {
            $form->fieldError('type', 'Escolha o tipo de resposta.');

            return null;
        }
        $condition = (string)$field->get('condition');
        $field->unsetProperty('condition');
        if ($condition !== '' && !isset($conditions[$condition])) {
            $form->fieldError('condition', 'Escolha uma das respostas da lista.');

            return null;
        }
        [$conditionKey, $conditionValue] = $condition === '' ? [null, null] : explode('=', $condition, 2);
        $field->set('condition_key', $conditionKey);
        $field->set('condition_value', $conditionValue);
        if ($field->get('type') === 'choice' && count(Service::lines((string)$field->get('options'))) < 2) {
            $form->fieldError('options', 'Escreva pelo menos duas opções, uma por linha.');

            return null;
        }

        $table = TableRegistry::get('Services.ServiceFields');
        if ($field->isNew()) {
            $field->set('service_id', (int)$service->id);
            $field->set('field_key', $table->uniqueKey((int)$service->id, (string)$field->get('label')));
            $field->set('position', $table->nextPosition((int)$service->id));
        }
        $field->set('options', $field->get('type') === 'choice' ? implode("\n", Service::lines((string)$field->get('options'))) : null);
        $description = trim((string)$field->get('description'));
        $field->set('description', $description === '' ? null : $description);
        $field->set('required', (int)self::checked($field->get('required')));
        if (!$table->save($field)) {
            $form->formError('Não foi possível guardar. Tente novamente.');

            return null;
        }
        $this->_putFlash('Pergunta guardada.');

        return $this->_redirectTo($serviceUrl);
    }

/**
 * What each conditional question of a service depends on, for its page:
 * field id => `text` («Pergunta» é «resposta») and `broken` (that answer no
 * longer exists, so the question would never be asked).
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param array<int, \Nata\ORM\Entity> $fields Its questions.
 * @return array<int, array{text: string, broken: bool}>
 */
    private function _conditionTexts(Entity $service, array $fields): array {
        $byKey = [];
        foreach ($fields as $field) {
            $byKey[(string)$field->field_key] = $field;
        }
        $texts = [];
        foreach ($fields as $field) {
            if (!$field->isConditional()) {
                continue;
            }
            $other = $byKey[(string)$field->condition_key] ?? null;
            $choices = $other === null ? [] : ($other->type === 'yes_no' ? ['Sim', 'Não'] : $other->choices($service));
            $texts[(int)$field->id] = [
                'text' => sprintf('«%s» é «%s»', $other === null ? (string)$field->condition_key : (string)$other->label, (string)$field->condition_value),
                'broken' => !in_array((string)$field->condition_value, $choices, true),
            ];
        }

        return $texts;
    }

/**
 * The answers a question may depend on: every answer of the other questions
 * with choices of the service that are asked always ("chave=resposta" =>
 * «Pergunta» é «resposta»).
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param \Nata\ORM\Entity $field The question being edited.
 * @return array<string, string>
 */
    private function _conditionOptions(Entity $service, Entity $field): array {
        $options = [];
        foreach (TableRegistry::get('Services.ServiceFields')->ofService((int)$service->id) as $other) {
            if ((int)$other->id === (int)$field->get('id') || !$other->hasChoices() || $other->isConditional()) {
                continue;
            }
            $choices = $other->type === 'yes_no' ? ['Sim', 'Não'] : $other->choices($service);
            foreach ($choices as $choice) {
                $options[$other->field_key . '=' . $choice] = sprintf('«%s» é «%s»', $other->label, $choice);
            }
        }

        return $options;
    }

/**
 * A field of a service of the tenant.
 *
 * @param int $id Field.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of another tenant.
 */
    private function _field(int $id): Entity {
        $field = TableRegistry::get('Services.ServiceFields')->find()->where(['ServiceFields.id' => $id])->first();
        if ($field === null) {
            throw new NotFoundException('Pergunta não encontrada.');
        }

        return $field;
    }

}
