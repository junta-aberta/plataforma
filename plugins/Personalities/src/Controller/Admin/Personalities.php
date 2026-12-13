<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Personalities\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesPhotos;
use App\Core\Content\Slugs;
use App\Core\Files\Photos;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Personalities\Model\Table\Personalities as PersonalitiesTable;

/**
 * Personalities: management (/gestao/personalidades). Each one has the kind,
 * the years, who they were, the photo (ManagesPhotos, one) with its origin
 * and, optionally, the biography that gives them a page of their own. A
 * living person (no year of death) is only shown with their consent: without
 * it, the list says so.
 */
class Personalities extends App {

    use ManagesContent;
    use ManagesPhotos;

/**
 * List of the personalities.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New personality.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a personality.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a personality and the photo (confirmation, then POST).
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
            'table' => 'Personalities.Personalities',
            'form' => 'Personalities.Personality/Main',
            'url' => '/gestao/personalidades',
            'order' => ['Personalities.position' => 'ASC', 'Personalities.name' => 'ASC', 'Personalities.id' => 'ASC'],
            'contain' => [Photos::ASSOCIATION],
            'titles' => [
                'index' => 'Personalidades',
                'add' => 'Nova personalidade',
                'edit' => 'Editar personalidade',
                'delete' => 'Apagar personalidade',
            ],
            'messages' => [
                'saved' => 'Personalidade guardada.',
                'deleted' => 'Personalidade apagada.',
                'notFound' => 'Personalidade não encontrada.',
            ],
            'defaults' => ['kind' => 'letters', 'position' => 0, 'published' => 1],
        ];
    }

/**
 * The photo as the form's value.
 *
 * @param \Nata\ORM\Entity $entity Personality.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_photosPrepare($entity);
    }

/**
 * The photo field without JavaScript.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Personality.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_photosFormReady($form, $entity, 'a página da personalidade e a partilha nas redes sociais');
        $this->set('flash', $this->_takeFlash());
    }

/**
 * The kind is of the list; the years are years, not in the future, and the
 * death after the birth; the photo sent is acceptable.
 *
 * @param \Nata\ORM\Entity $entity Personality.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = $this->_photosErrors($entity, $this->_contentForm, PersonalitiesTable::MAX_PHOTOS);
        if (!isset(PersonalitiesTable::KINDS[(string)$entity->get('kind')])) {
            $errors['kind'] = 'Escolha a área.';
        }
        $currentYear = (int)date('Y');
        foreach (['born_year' => 'nascimento', 'died_year' => 'morte'] as $column => $what) {
            $year = trim((string)$entity->get($column));
            if ($year !== '' && (!ctype_digit($year) || (int)$year < 1000 || (int)$year > $currentYear)) {
                $errors[$column] = sprintf('Escreva o ano de %s com quatro algarismos, como 1890.', $what);
            }
        }
        $born = trim((string)$entity->get('born_year'));
        $died = trim((string)$entity->get('died_year'));
        if (!isset($errors['born_year']) && !isset($errors['died_year']) && $born !== '' && $died !== '' && (int)$died < (int)$born) {
            $errors['died_year'] = 'O ano da morte tem de ser depois do de nascimento.';
        }
        if (trim((string)$entity->get('position')) !== '' && !ctype_digit(trim((string)$entity->get('position')))) {
            $errors['position'] = 'Escreva um número inteiro, como 1 ou 10.';
        }

        return $errors;
    }

/**
 * Cleans the fields: the slug of a new personality (an existing one keeps its
 * address), the years as numbers, the checkboxes as 0/1, the empty texts as
 * null (the photo is saved after the record).
 *
 * @param \Nata\ORM\Entity $entity Personality.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $entity->set('name', trim((string)$entity->get('name')));
        if (empty($entity->get('id')) || (string)$entity->get('slug') === '') {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('name'), $entity->get('id') ? (int)$entity->get('id') : null));
        }
        foreach (['summary', 'biography', 'photo_credit'] as $column) {
            $entity->set($column, trim((string)$entity->get($column)) ?: null);
        }
        foreach (['born_year', 'died_year'] as $column) {
            $year = trim((string)$entity->get($column));
            $entity->set($column, $year === '' ? null : (int)$year);
        }
        foreach (['living_consent', 'published'] as $column) {
            $value = $entity->get($column);
            $entity->set($column, (int)(is_array($value) ? in_array('1', array_map('strval', $value), true) : (bool)$value));
        }
        if ($entity->get('died_year') !== null) {
            $entity->set('living_consent', 0);
        }
        $entity->set('position', (int)trim((string)$entity->get('position')));
        $this->_photosBeforeSave($entity);
    }

/**
 * Saves the photo (new, removed).
 *
 * @param \Nata\ORM\Entity $entity Personality.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $this->_photosAfterSave($entity, 'personalities');
    }

/**
 * Deletes the photo of a deleted personality.
 *
 * @param \Nata\ORM\Entity $entity Personality.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_photosAfterDelete($entity);
    }

}
