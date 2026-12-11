<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Form\ServiceRequest;

use App\Core\Files\Uploads;
use App\Core\Streets\StreetList;
use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use Services\Model\Table\ServiceRequests;
use Services\Service\RequestSteps;
use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * Online request of a service (/servicos/<slug>/pedir), built from the
 * service's configuration: the contact (name; email and phone when there is no
 * account), one element per field of the service (field_<key>), the data of
 * each witness (witness<n>_<key>). The controller passes the service
 * (`service`), its fields (`fields`) and whether a contact is asked
 * (`askContact`) as options of the form; `step` (RequestSteps) loads only the
 * elements of one step of a request in steps (the documents are on the
 * review step).
 *
 * Sent by AJAX like the other forms, with the documents in an upload field
 * (without JavaScript, a multipart POST with its file input), read by
 * App\Core\Files\Uploads.
 */
class Main extends App {

    use UploadFieldTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->allowFiles(true);

        $service = $this->config('service');
        $step = $this->config('step');
        $elements = [];
        if ($step === null || $step === RequestSteps::CONTACT) {
            $elements[] = [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome completo',
                'description' => 'Tal como no documento de identificação.',
                'maxLength' => 150,
                'required' => true,
                'attrs' => ['autocomplete' => 'name'],
            ];
            if ($this->config('askContact')) {
                $elements[] = [
                    'type' => 'email',
                    'name' => 'email',
                    'label' => 'Email',
                    'description' => 'Recebe um link para confirmar o pedido e acompanhá-lo.',
                    'maxLength' => 254,
                    'required' => true,
                    'attrs' => ['autocomplete' => 'email', 'spellcheck' => 'false'],
                ];
            }
            $elements[] = [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'description' => 'Se preferir que a junta lhe ligue.',
                'maxLength' => 30,
                'attrs' => ['autocomplete' => 'tel', 'inputmode' => 'tel'],
            ];
        }
        if ($step === null || $step === RequestSteps::QUESTIONS) {
            $fields = (array)$this->config('fields');
            foreach ($fields as $field) {
                $elements[] = self::fieldElement($field, $service instanceof Entity ? $service : null, $fields);
            }
        }
        if (($step === null || $step === RequestSteps::WITNESSES) && $service instanceof Entity) {
            for ($number = 1; $number <= (int)$service->witnesses; $number++) {
                foreach ($service->witnessFieldKeys() as $key) {
                    $elements[] = self::witnessElement($number, $key);
                }
            }
        }

        if ($step === null || $step === RequestSteps::REVIEW) {
            $maxFiles = (int)Configure::read('Services.maxAttachments');
            $maxBytes = (int)Configure::read('Services.maxAttachmentBytes');
            $elements[] = $this->uploadField('attachments', 'Documentos', Uploads::DOCUMENTS, $maxBytes, $maxFiles, [
                'choose' => 'Escolher documentos',
                'hint' => sprintf('Até %d ficheiros (%s, até %d MB cada).', $maxFiles, Uploads::typeList(Uploads::DOCUMENTS), intdiv($maxBytes, 1024 * 1024)),
            ]);
        }
        if ($step === RequestSteps::REVIEW) {
            // The review may be sent without documents: a field that is always there.
            $elements[] = ['type' => 'hidden', 'name' => 'confirm', 'value' => 1, 'readOnly' => true];
        }

        $this->elements()->loadAll($elements);
    }

/**
 * Name of the element of a field of the service.
 *
 * @param string $key Key of the field.
 * @return string
 */
    public static function fieldName(string $key): string {
        return 'field_' . $key;
    }

/**
 * Name of the element of a datum of a witness.
 *
 * @param int $number Witness (1, 2, ...).
 * @param string $key Key of ServiceRequests::WITNESS_FIELDS.
 * @return string
 */
    public static function witnessName(int $number, string $key): string {
        return sprintf('witness%d_%s', $number, $key);
    }

/**
 * Element of a field of the service, by its type. A question of one case
 * only (ServiceField::isConditional()) is never required by the form: the
 * controller requires it when its condition holds; its description says when
 * to answer, and junta-aberta.js shows it only then (data-shown-when).
 *
 * @param \Nata\ORM\Entity $field Field.
 * @param \Nata\ORM\Entity|null $service The service (choices of the fee
 *   categories and of the exemptions).
 * @param array<int, \Nata\ORM\Entity> $fields All the fields of the service
 *   (the label of the question a conditional one depends on).
 * @return array Element config.
 */
    public static function fieldElement(Entity $field, ?Entity $service = null, array $fields = []): array {
        $element = [
            'name' => self::fieldName((string)$field->field_key),
            'label' => (string)$field->label,
            'required' => (bool)$field->required,
        ];
        $description = (string)$field->description;
        $attrs = [];
        if ($field->isConditional()) {
            $element['required'] = false;
            if ($field->required) {
                $element['label.optional'] = false;
            }
            $controlLabel = (string)$field->condition_key;
            foreach ($fields as $other) {
                if ((string)$other->field_key === (string)$field->condition_key) {
                    $controlLabel = (string)$other->label;
                }
            }
            $description = trim(sprintf('Só se respondeu «%s» em «%s». %s', $field->condition_value, $controlLabel, $description));
            $attrs = [
                'data-shown-when' => self::fieldName((string)$field->condition_key),
                'data-shown-value' => (string)$field->condition_value,
            ];
        }
        if ($description !== '') {
            $element['description'] = $description;
        }
        $element = self::_typeElement($field, $service, $element);
        if ($attrs !== []) {
            $element['attrs'] = (array)($element['attrs'] ?? []) + $attrs;
        }

        return $element;
    }

/**
 * The element of a field by its type.
 *
 * @param \Nata\ORM\Entity $field Field.
 * @param \Nata\ORM\Entity|null $service The service.
 * @param array $element Name, label, required and description.
 * @return array Element config.
 */
    private static function _typeElement(Entity $field, ?Entity $service, array $element): array {
        switch ((string)$field->type) {
            case 'fee_category':
            case 'exemption':
                $choices = $field->choices($service);

                return $element + ['type' => 'select', 'options' => ['' => 'Escolha…'] + ($choices === [] ? [] : array_combine($choices, $choices))];
            case 'textarea':
                return $element + ['type' => 'textarea', 'maxLength' => 3000, 'rows' => 5];
            case 'number':
                return $element + ['type' => 'text', 'maxLength' => 20, 'attrs' => ['inputmode' => 'decimal']];
            case 'date':
                return $element + ['type' => 'date', 'prepend' => false];
            case 'choice':
                $choices = $field->choices();

                return $element + ['type' => 'select', 'options' => ['' => 'Escolha…'] + array_combine($choices, $choices)];
            case 'yes_no':
                return $element + ['type' => 'select', 'options' => ['' => 'Escolha…', 'Sim' => 'Sim', 'Não' => 'Não']];
            case 'address':
                return $element + [
                    'type' => 'text',
                    'maxLength' => 255,
                    'attrs' => ['autocomplete' => 'street-address'] + StreetList::inputAttributes(),
                ];
            case 'tax_number':
                return $element + [
                    'type' => 'fiscalId',
                    'country' => 'pt',
                    'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'off', 'maxlength' => '11'],
                ];
            default:
                return $element + ['type' => 'text', 'maxLength' => 255];
        }
    }

/**
 * Element of a datum of a witness.
 *
 * @param int $number Witness (1, 2, ...).
 * @param string $key Key of ServiceRequests::WITNESS_FIELDS.
 * @return array Element config.
 */
    public static function witnessElement(int $number, string $key): array {
        $element = [
            'name' => self::witnessName($number, $key),
            'label' => ServiceRequests::WITNESS_FIELDS[$key],
            'required' => true,
        ];
        if ($key === 'tax_number') {
            return $element + [
                'type' => 'fiscalId',
                'country' => 'pt',
                'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'off', 'maxlength' => '11'],
            ];
        }
        if ($key === 'address') {
            return $element + ['type' => 'text', 'maxLength' => 255, 'attrs' => StreetList::inputAttributes()];
        }
        if ($key === 'phone') {
            return $element + ['type' => 'text', 'maxLength' => 30, 'attrs' => ['inputmode' => 'tel']];
        }

        return $element + ['type' => 'text', 'maxLength' => $key === 'name' ? 150 : 40];
    }

}
