<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Directory\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\Table;

/**
 * Directory: management (/gestao/diretorio).
 */
class Directory extends App {

    use ManagesContent;

/**
 * List of the entries.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New entry.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit an entry.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete an entry (confirmation, then POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        return $this->_contentDelete((int)$id);
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Directory.DirectoryEntries',
            'form' => 'Directory.DirectoryEntry/Main',
            'url' => '/gestao/diretorio',
            'order' => ['DirectoryEntries.category' => 'ASC', 'DirectoryEntries.position' => 'ASC', 'DirectoryEntries.name' => 'ASC'],
            'titles' => [
                'index' => 'Diretório',
                'add' => 'Nova entrada do diretório',
                'edit' => 'Editar entrada do diretório',
                'delete' => 'Apagar entrada do diretório',
            ],
            'messages' => [
                'saved' => 'Entrada guardada.',
                'deleted' => 'Entrada apagada.',
                'notFound' => 'Entrada não encontrada.',
            ],
            'defaults' => ['published' => 1],
        ];
    }

/**
 * A known category, a whole number for the order and a web address that is
 * really one (never javascript: or similar).
 *
 * @param \Nata\ORM\Entity $entity Entry.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = [];
        if (!array_key_exists((string)$entity->get('category'), (array)Configure::read('Directory.categories'))) {
            $errors['category'] = 'Escolha a categoria.';
        }
        $position = trim((string)$entity->get('position'));
        if ($position !== '' && !ctype_digit($position)) {
            $errors['position'] = 'Escreva um número inteiro, por exemplo 1.';
        }
        $website = trim((string)$entity->get('website'));
        if ($website !== '' && (!preg_match('#^https?://#i', $website) || filter_var($website, FILTER_VALIDATE_URL) === false)) {
            $errors['website'] = 'Escreva o endereço completo, começado por https://';
        }

        return $errors;
    }

/**
 * Empty texts become null; the flags and the order become numbers.
 *
 * @param \Nata\ORM\Entity $entity Entry.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        foreach (['description', 'address', 'phone', 'email', 'website', 'opening_hours'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
        $entity->set('position', (int)$entity->get('position'));
        $entity->set('on_home', (int)(bool)$entity->get('on_home'));
        $entity->set('published', (int)(bool)$entity->get('published'));
    }

}
