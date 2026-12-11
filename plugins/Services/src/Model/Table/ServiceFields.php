<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Model\Table;

use App\Core\Content\Slugs;
use App\Core\Tenancy\TenantScopedTable;

/**
 * Fields of the online form of a service: table service_fields (domain table,
 * scoped by tenant). Only the types of TYPES exist: a service never needs
 * code for its form.
 */
class ServiceFields extends TenantScopedTable {

/**
 * Types of field: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const TYPES = [
        'text' => 'Texto curto',
        'textarea' => 'Texto longo',
        'number' => 'Número',
        'date' => 'Data',
        'choice' => 'Escolha de uma opção',
        'yes_no' => 'Sim ou não',
        'address' => 'Morada (com as ruas da freguesia)',
        'tax_number' => 'NIF',
        'fee_category' => 'Categoria da taxa (as da tabela de taxas do serviço)',
        'exemption' => 'Isenção (as isenções do serviço)',
    ];

/**
 * Types whose answer is one of a list (a select; a question may depend on
 * one of these).
 *
 * @var array<int, string>
 */
    public const CHOICE_TYPES = ['choice', 'yes_no', 'fee_category', 'exemption'];

/**
 * Keys that are not free for a field (the common fields of every request).
 *
 * @var array<int, string>
 */
    public const RESERVED_KEYS = ['nome', 'email', 'telefone', 'numero', 'data'];

/**
 * Fields of a service, in their order.
 *
 * @param int $serviceId Service.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function ofService(int $serviceId): array {
        return $this->find()
            ->where(['ServiceFields.service_id' => $serviceId])
            ->order(['ServiceFields.position' => 'ASC', 'ServiceFields.id' => 'ASC'])
            ->toArray();
    }

/**
 * Moves a field one place up or down. The positions of the service's fields
 * are renumbered 1..n first, so that gaps never block a move.
 *
 * @param int $serviceId Service.
 * @param int $id Field.
 * @param int $direction -1 (up) or 1 (down).
 * @return bool Whether it moved.
 */
    public function move(int $serviceId, int $id, int $direction): bool {
        $ids = array_map(fn ($field) => (int)$field->id, $this->ofService($serviceId));
        $index = array_search($id, $ids, true);
        $target = $index === false ? false : $index + $direction;
        if ($index === false || $target < 0 || $target >= count($ids)) {
            return false;
        }
        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
        foreach ($ids as $position => $fieldId) {
            $this->updateAll(['position' => $position + 1], ['id' => $fieldId]);
        }

        return true;
    }

/**
 * Position for a new field of a service: after the last one.
 *
 * @param int $serviceId Service.
 * @return int
 */
    public function nextPosition(int $serviceId): int {
        $query = $this->find();
        $row = $query
            ->select(['highest' => $query->func()->max('ServiceFields.position')])
            ->where(['ServiceFields.service_id' => $serviceId])
            ->hydrate(false)
            ->first();

        return (int)($row['highest'] ?? 0) + 1;
    }

/**
 * A key for a new field of a service, from its label ("Data de nascimento" →
 * "data_de_nascimento"), not used by another field of the service nor reserved.
 *
 * @param int $serviceId Service.
 * @param string $label Label.
 * @return string
 */
    public function uniqueKey(int $serviceId, string $label): string {
        $base = substr(str_replace('-', '_', Slugs::fromText($label)), 0, 34);
        $base = rtrim($base, '_');
        if ($base === '' || $base === 'conteudo' || ctype_digit($base[0])) {
            $base = 'campo';
        }
        $candidate = $base;
        for ($number = 2; ; $number++) {
            $taken = in_array($candidate, self::RESERVED_KEYS, true) || $this->exists([
                'ServiceFields.service_id' => $serviceId,
                'ServiceFields.field_key' => $candidate,
            ]);
            if (!$taken) {
                return $candidate;
            }
            $candidate = $base . '_' . $number;
        }
    }

}
