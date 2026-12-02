<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Streets\Model\Table\Streets as StreetsTable;
use App\Core\Streets\StreetList;
use InvalidArgumentException;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Streets of the freguesia: management (/gestao/ruas), one by one or imported
 * from a list.
 */
class Streets extends App {

    use ManagesContent;

/**
 * List of the streets.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New street.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a street.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a street (confirmation, then POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        return $this->_contentDelete((int)$id);
    }

/**
 * Import a list of streets (one per line).
 *
 * @return \Nata\Http\Response|null
 */
    public function import() {
        $this->_title('Importar ruas');
        $form = $this->Form->get('Street/Import', ['action' => '/gestao/ruas/importar']);
        if (!$form->isValid()) {
            return null;
        }
        try {
            $result = StreetList::import((string)$form->data('streets'));
        } catch (InvalidArgumentException $exception) {
            $form->fieldError('streets', $exception->getMessage());

            return null;
        }
        $created = $result['created'] === 1 ? '1 rua importada' : sprintf('%d ruas importadas', $result['created']);
        $skipped = match (true) {
            $result['skipped'] === 0 => '',
            $result['skipped'] === 1 => ' (1 já estava na lista)',
            default => sprintf(' (%d já estavam na lista)', $result['skipped']),
        };
        $this->_putFlash($created . $skipped . '.');

        return $this->_redirectTo('/gestao/ruas');
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Streets.Streets',
            'form' => 'Street/Main',
            'url' => '/gestao/ruas',
            'order' => ['Streets.name' => 'ASC', 'Streets.postal_code' => 'ASC'],
            'titles' => [
                'index' => 'Ruas',
                'add' => 'Nova rua',
                'edit' => 'Editar rua',
                'delete' => 'Apagar rua',
            ],
            'messages' => [
                'saved' => 'Rua guardada.',
                'deleted' => 'Rua apagada.',
                'notFound' => 'Rua não encontrada.',
            ],
        ];
    }

/**
 * A valid postal code; a street with the same name and postal code is a duplicate.
 *
 * @param \Nata\ORM\Entity $entity Street.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $postalCode = trim((string)$entity->get('postal_code'));
        if ($postalCode !== '' && !preg_match(StreetsTable::POSTAL_CODE, $postalCode)) {
            return ['postal_code' => 'Escreva o código postal no formato 0000-000.'];
        }
        $conditions = ['Streets.name' => trim((string)$entity->get('name'))];
        $conditions += $postalCode === '' ? ['Streets.postal_code IS' => null] : ['Streets.postal_code' => $postalCode];
        if (!empty($entity->get('id'))) {
            $conditions['Streets.id !='] = (int)$entity->get('id');
        }
        if (TableRegistry::get('Streets.Streets')->exists($conditions)) {
            return ['name' => 'Esta rua já está na lista.'];
        }

        return [];
    }

/**
 * Empty optional fields become null.
 *
 * @param \Nata\ORM\Entity $entity Street.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $entity->set('name', trim((string)$entity->get('name')));
        foreach (['postal_code', 'locality'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
    }

}
