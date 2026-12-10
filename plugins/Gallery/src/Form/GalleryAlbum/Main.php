<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Gallery\Form\GalleryAlbum;

use App\Core\Files\Photos;
use App\Form\App;
use App\Form\Traits\ImageFieldsTrait;

/**
 * An album of the gallery: title, day of the photos, text, publication and
 * its photos (App\Core\Files\Photos; ManagesPhotos in the controller).
 */
class Main extends App {

    use ImageFieldsTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        // Without JavaScript the photos go as a multipart POST.
        $this->allowFiles(true);

        $this->elements()->loadAll(array_merge([
            [
                'type' => 'text',
                'name' => 'title',
                'label' => 'Título',
                'description' => 'Por exemplo «Festa de São João» ou «Inauguração do parque infantil».',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'date',
                'name' => 'taken_on',
                'label' => 'Data',
                'description' => 'O dia das fotografias.',
                'prepend' => false,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Texto',
                'tooltip' => 'Aparece por cima das fotografias. Parágrafos separados por uma linha em branco.',
                'maxLength' => 2000,
                'rows' => 4,
            ],
            [
                'type' => 'checkbox',
                'name' => 'published',
                'label' => 'Publicação',
                'options' => [1 => 'Visível no site'],
                'multiple' => false,
                'required' => false,
            ],
        ], $this->fieldsPhotos(Photos::MAX)));
    }

}
