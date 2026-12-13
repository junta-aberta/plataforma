<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Associations\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesPhotos;
use App\Core\Content\Slugs;
use App\Core\Files\Photos;
use Associations\Model\Table\Associations as AssociationsTable;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;

/**
 * Associations and institutions: management (/gestao/associacoes). Each one
 * has its kind, what it does, the logo (ManagesPhotos, one photo), the
 * contacts, the seat with its point on the map of the freguesia (the pin
 * fills the latitude and the longitude; they can also be typed or pasted)
 * and, optionally, a longer text that gives it its own page.
 */
class Associations extends App {

    use ManagesContent;
    use ManagesPhotos;

/**
 * Two coordinates pasted in one field, as the maps copy them:
 * "41.442103, -8.296114" (decimal points, so that "41,44" stays one number).
 *
 * @var string
 */
    private const PASTED_PAIR = '/^\s*(-?\d{1,3}\.\d+)\s*[,;]\s*(-?\d{1,3}\.\d+)\s*$/';

/**
 * List of the associations.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New association.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit an association.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete an association and its logo (confirmation, then POST).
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
            'table' => 'Associations.Associations',
            'form' => 'Associations.Association/Main',
            'url' => '/gestao/associacoes',
            'order' => ['Associations.position' => 'ASC', 'Associations.name' => 'ASC', 'Associations.id' => 'ASC'],
            'contain' => [Photos::ASSOCIATION],
            'titles' => [
                'index' => 'Associações e instituições',
                'add' => 'Nova associação ou instituição',
                'edit' => 'Editar associação ou instituição',
                'delete' => 'Apagar associação ou instituição',
            ],
            'messages' => [
                'saved' => 'Associação guardada.',
                'deleted' => 'Associação apagada.',
                'notFound' => 'Associação não encontrada.',
            ],
            'defaults' => ['kind' => 'sport', 'position' => 0, 'published' => 1],
        ];
    }

/**
 * The logo as the form's value; the coordinates as people read them.
 *
 * @param \Nata\ORM\Entity $entity Association.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_photosPrepare($entity);
        foreach (['latitude', 'longitude'] as $column) {
            if ($entity->get($column) !== null && (string)$entity->get($column) !== '') {
                $entity->set($column, sprintf('%.6F', (float)$entity->get($column)));
            }
        }
    }

/**
 * The logo field without JavaScript and the map of the freguesia, where the
 * pin marks the seat.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Association.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_photosFormReady($form, $entity, 'a partilha nas redes sociais');
        $this->_streetMap();
        $this->set('flash', $this->_takeFlash());
    }

/**
 * The kind is of the list; the coordinates are both or none and on Earth;
 * the email and the site are valid; the logo sent is acceptable.
 *
 * @param \Nata\ORM\Entity $entity Association.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = $this->_photosErrors($entity, $this->_contentForm, AssociationsTable::MAX_LOGOS);
        if (!isset(AssociationsTable::KINDS[(string)$entity->get('kind')])) {
            $errors['kind'] = 'Escolha o tipo.';
        }
        $this->_splitPastedPair($entity);
        $latitudeText = trim((string)$entity->get('latitude'));
        $longitudeText = trim((string)$entity->get('longitude'));
        $latitude = AssociationsTable::coordinate($latitudeText);
        $longitude = AssociationsTable::coordinate($longitudeText);
        if ($latitudeText !== '' && ($latitude === null || abs($latitude) > 90)) {
            $errors['latitude'] = 'Escreva a latitude em graus, como 41.442103, ou marque a sede no mapa.';
        }
        if ($longitudeText !== '' && ($longitude === null || abs($longitude) > 180)) {
            $errors['longitude'] = 'Escreva a longitude em graus, como -8.296114, ou marque a sede no mapa.';
        }
        if (!isset($errors['latitude'], $errors['longitude']) && ($latitudeText === '') !== ($longitudeText === '')) {
            $errors[$latitudeText === '' ? 'latitude' : 'longitude'] = 'Escreva as duas coordenadas, ou nenhuma.';
        }
        $email = trim((string)$entity->get('email'));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Escreva um email válido, como geral@exemplo.pt.';
        }
        $website = trim((string)$entity->get('website'));
        if ($website !== '' && (!preg_match('#^https?://#i', $website) || filter_var($website, FILTER_VALIDATE_URL) === false)) {
            $errors['website'] = 'Escreva o endereço completo, começado por https://';
        }
        if (trim((string)$entity->get('position')) !== '' && !ctype_digit(trim((string)$entity->get('position')))) {
            $errors['position'] = 'Escreva um número inteiro, como 1 ou 10.';
        }

        return $errors;
    }

/**
 * Cleans the fields: the slug of a new association (an existing one keeps its
 * address), the coordinates as numbers, the checkbox as 0/1, the empty texts
 * as null (the logo is saved after the record).
 *
 * @param \Nata\ORM\Entity $entity Association.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $entity->set('name', trim((string)$entity->get('name')));
        if (empty($entity->get('id')) || (string)$entity->get('slug') === '') {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('name'), $entity->get('id') ? (int)$entity->get('id') : null));
        }
        foreach (['summary', 'description', 'address', 'phone', 'email', 'website'] as $column) {
            $entity->set($column, trim((string)$entity->get($column)) ?: null);
        }
        $entity->set('latitude', AssociationsTable::coordinate($entity->get('latitude')));
        $entity->set('longitude', AssociationsTable::coordinate($entity->get('longitude')));
        $entity->set('position', (int)trim((string)$entity->get('position')));
        $published = $entity->get('published');
        $entity->set('published', (int)(is_array($published) ? in_array('1', array_map('strval', $published), true) : (bool)$published));
        $entity->unsetProperty('location_accuracy');
        $this->_photosBeforeSave($entity);
    }

/**
 * Saves the logo (new, removed).
 *
 * @param \Nata\ORM\Entity $entity Association.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $this->_photosAfterSave($entity, 'associations');
    }

/**
 * Deletes the logo of a deleted association.
 *
 * @param \Nata\ORM\Entity $entity Association.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_photosAfterDelete($entity);
    }

/**
 * Both coordinates pasted in the latitude (or the longitude) field, as the
 * maps copy them, go each to its field.
 *
 * @param \Nata\ORM\Entity $entity Association.
 * @return void
 */
    private function _splitPastedPair(Entity $entity): void {
        foreach (['latitude', 'longitude'] as $column) {
            if (preg_match(self::PASTED_PAIR, (string)$entity->get($column), $matches)) {
                $entity->set('latitude', $matches[1]);
                $entity->set('longitude', $matches[2]);

                return;
            }
        }
    }

}
