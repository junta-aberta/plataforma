<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Model\Entity;

use Services\Form\ServiceRequest\Main as RequestForm;
use Services\Model\Table\ServiceFields;
use Nata\ORM\Entity;

/**
 * A field of the online form of a service.
 */
class ServiceField extends Entity {

/**
 * Type label (pt-PT).
 *
 * @return string
 */
    public function typeLabel(): string {
        return ServiceFields::TYPES[(string)$this->type] ?? (string)$this->type;
    }

/**
 * Choices of a field with choices: the lines of its options ('choice'), the
 * categories of the service's fee table ('fee_category') or its exemptions
 * ('exemption').
 *
 * @param \Nata\ORM\Entity|null $service The service (for the last two types).
 * @return array<int, string>
 */
    public function choices(?Entity $service = null): array {
        if ($this->type === 'fee_category') {
            return $service instanceof Service ? $service->feeCategories() : [];
        }
        if ($this->type === 'exemption') {
            return $service instanceof Service ? $service->exemptionList() : [];
        }

        return Service::lines((string)$this->options);
    }

/**
 * Whether the field has choices (a select in the form).
 *
 * @return bool
 */
    public function hasChoices(): bool {
        return in_array((string)$this->type, ServiceFields::CHOICE_TYPES, true);
    }

/**
 * Whether the field is asked only in one case (when another question has a
 * given answer).
 *
 * @return bool
 */
    public function isConditional(): bool {
        return (string)$this->condition_key !== '' && (string)$this->condition_value !== '';
    }

/**
 * Whether the field applies to a request with these answers: always for an
 * ordinary field; for a conditional one, when the question it depends on
 * has its answer.
 *
 * @param array<string, mixed> $data Answers, by element name (field_<key>).
 * @return bool
 */
    public function appliesTo(array $data): bool {
        if (!$this->isConditional()) {
            return true;
        }

        return trim((string)($data[RequestForm::fieldName((string)$this->condition_key)] ?? '')) === (string)$this->condition_value;
    }

}
