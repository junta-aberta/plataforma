<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Model\Entity;

use Domain\Services\Model\Table\ServiceRequests;
use Nata\ORM\Entity;

/**
 * An online request of a service.
 */
class ServiceRequest extends Entity {

/**
 * Answers to the service's fields, as they were asked: key, label, value.
 *
 * @return array<int, array{key: string, label: string, value: string}>
 */
    public function answerList(): array {
        $answers = [];
        foreach (self::_decode($this->get('answers')) as $answer) {
            if (is_array($answer) && isset($answer['key'])) {
                $answers[] = [
                    'key' => (string)$answer['key'],
                    'label' => (string)($answer['label'] ?? $answer['key']),
                    'value' => (string)($answer['value'] ?? ''),
                ];
            }
        }

        return $answers;
    }

/**
 * Answer to a field, by key ('' when missing).
 *
 * @param string $key Key of the field.
 * @return string
 */
    public function answer(string $key): string {
        foreach ($this->answerList() as $answer) {
            if ($answer['key'] === $key) {
                return $answer['value'];
            }
        }

        return '';
    }

/**
 * Witnesses: each one as label => value, in the order of WITNESS_FIELDS.
 *
 * @return array<int, array<string, string>>
 */
    public function witnessList(): array {
        $witnesses = [];
        foreach (self::_decode($this->get('witnesses')) as $witness) {
            if (!is_array($witness)) {
                continue;
            }
            $data = [];
            foreach (ServiceRequests::WITNESS_FIELDS as $key => $label) {
                if (isset($witness[$key]) && (string)$witness[$key] !== '') {
                    $data[$label] = (string)$witness[$key];
                }
            }
            $witnesses[] = $data;
        }

        return $witnesses;
    }

/**
 * Number as shown to people ("Pedido n.º 12").
 *
 * @return string
 */
    public function reference(): string {
        return sprintf('Pedido n.º %d', (int)$this->number);
    }

/**
 * A JSON column as an array.
 *
 * @param mixed $value Stored value.
 * @return array
 */
    private static function _decode(mixed $value): array {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? $value : [];
    }

}
