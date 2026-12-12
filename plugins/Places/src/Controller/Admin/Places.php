<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Places\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesPhotos;
use App\Core\Content\Slugs;
use App\Core\Files\Photos;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Places\Model\Table\Places as PlacesTable;

/**
 * Places of interest: management (/gestao/locais). Each place has its text,
 * the point on the map (the map of the freguesia's pin fills the latitude and
 * the longitude; they can also be typed or pasted), how to visit it, what
 * there is on the spot, the contacts and the photos (ManagesPhotos: the cover,
 * the order and the description of each).
 */
class Places extends App {

    use ManagesContent;
    use ManagesPhotos;

/**
 * What the large use of the cover is, for the warning of the photos field.
 *
 * @var string
 */
    private const LARGE_USE = 'a página do local e a partilha nas redes sociais';

/**
 * Two coordinates pasted in one field, as the maps copy them:
 * "41.442103, -8.296114" (decimal points, so that "41,44" stays one number).
 *
 * @var string
 */
    private const PASTED_PAIR = '/^\s*(-?\d{1,3}\.\d+)\s*[,;]\s*(-?\d{1,3}\.\d+)\s*$/';

/**
 * List of the places.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New place.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a place.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a place and its photos (confirmation, then POST).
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
            'table' => 'Places.Places',
            'form' => 'Places.Place/Main',
            'url' => '/gestao/locais',
            'order' => ['Places.position' => 'ASC', 'Places.name' => 'ASC', 'Places.id' => 'ASC'],
            'contain' => [Photos::ASSOCIATION],
            'titles' => [
                'index' => 'Locais de interesse',
                'add' => 'Novo local',
                'edit' => 'Editar local',
                'delete' => 'Apagar local',
            ],
            'messages' => [
                'saved' => 'Local guardado.',
                'deleted' => 'Local apagado.',
                'notFound' => 'Local não encontrado.',
            ],
            'defaults' => ['category' => 'heritage', 'position' => 0, 'published' => 1],
        ];
    }

/**
 * The photos and the point of interest of the cover as the form's values;
 * the coordinates as people read them.
 *
 * @param \Nata\ORM\Entity $entity Place.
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
 * The photos field without JavaScript, the warning about the cover's size and
 * the map of the freguesia, where the pin marks the place.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Place.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_photosFormReady($form, $entity, self::LARGE_USE);
        $this->_streetMap();
        $this->set('flash', $this->_takeFlash());
    }

/**
 * The category is of the list; the coordinates are both or none and on
 * Earth; the email and the site are valid; the photos sent are acceptable.
 *
 * @param \Nata\ORM\Entity $entity Place.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = $this->_photosErrors($entity, $this->_contentForm, Photos::MAX);
        if (!isset(PlacesTable::CATEGORIES[(string)$entity->get('category')])) {
            $errors['category'] = 'Escolha a categoria.';
        }
        $this->_splitPastedPair($entity);
        $latitudeText = trim((string)$entity->get('latitude'));
        $longitudeText = trim((string)$entity->get('longitude'));
        $latitude = PlacesTable::coordinate($latitudeText);
        $longitude = PlacesTable::coordinate($longitudeText);
        if ($latitudeText !== '' && ($latitude === null || abs($latitude) > 90)) {
            $errors['latitude'] = 'Escreva a latitude em graus, como 41.442103, ou marque o local no mapa.';
        }
        if ($longitudeText !== '' && ($longitude === null || abs($longitude) > 180)) {
            $errors['longitude'] = 'Escreva a longitude em graus, como -8.296114, ou marque o local no mapa.';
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
 * Cleans the fields: the slug of a new place (an existing one keeps its
 * address), the coordinates as numbers, the facilities of the list, the
 * checkbox as 0/1, the empty texts as null (the photos are saved after the
 * record).
 *
 * @param \Nata\ORM\Entity $entity Place.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $entity->set('name', trim((string)$entity->get('name')));
        if (empty($entity->get('id')) || (string)$entity->get('slug') === '') {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('name'), $entity->get('id') ? (int)$entity->get('id') : null));
        }
        foreach (['summary', 'description', 'address', 'visiting', 'accessibility', 'phone', 'email', 'website'] as $column) {
            $entity->set($column, trim((string)$entity->get($column)) ?: null);
        }
        $entity->set('latitude', PlacesTable::coordinate($entity->get('latitude')));
        $entity->set('longitude', PlacesTable::coordinate($entity->get('longitude')));
        $facilities = array_values(array_intersect(array_keys(PlacesTable::FACILITIES), array_map('strval', (array)$entity->get('facilities'))));
        $entity->set('facilities', $facilities === [] ? null : $facilities);
        $entity->set('position', (int)trim((string)$entity->get('position')));
        $published = $entity->get('published');
        $entity->set('published', (int)(is_array($published) ? in_array('1', array_map('strval', $published), true) : (bool)$published));
        $entity->unsetProperty('location_accuracy');
        $this->_photosBeforeSave($entity);
    }

/**
 * Saves the photos (new, removed, the cover).
 *
 * @param \Nata\ORM\Entity $entity Place.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $this->_photosAfterSave($entity, 'places');
    }

/**
 * Deletes the photos of a deleted place.
 *
 * @param \Nata\ORM\Entity $entity Place.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_photosAfterDelete($entity);
    }

/**
 * Both coordinates pasted in the latitude (or the longitude) field, as the
 * maps copy them, go each to its field.
 *
 * @param \Nata\ORM\Entity $entity Place.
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
