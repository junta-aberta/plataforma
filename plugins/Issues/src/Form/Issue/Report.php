<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Issues\Form\Issue;

use App\Core\Files\Uploads;
use App\Core\Streets\StreetList;
use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use Nata\Core\Configure;

/**
 * Reporting an issue (public page /ocorrencias/nova).
 *
 * Sent by AJAX like the other forms, with the photos in an upload field
 * (without JavaScript, a multipart POST with its file input), read by
 * App\Core\Files\Uploads. The location comes in the hidden fields: filled
 * by public/js/junta-aberta.js when the person presses "Usar a minha
 * localização", or by public/js/street-map.js when they place the pin on
 * the map (the freguesia's map, when it has one).
 */
class Report extends App {

    use UploadFieldTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->allowFiles(true);

        $this->elements()->loadAll([
            [
                'type' => 'select',
                'name' => 'category',
                'label' => 'Tipo de problema',
                'required' => true,
                'options' => ['' => 'Escolha…'] + (array)Configure::read('Issues.categories'),
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'description' => 'O que se passa e desde quando, se souber.',
                'maxLength' => 2000,
                'rows' => 5,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Onde é?',
                'description' => 'Rua e número mais próximo, ou o nome do sítio.',
                'maxLength' => 255,
                'required' => true,
                'attrs' => ['autocomplete' => 'street-address'] + StreetList::inputAttributes(),
            ],
            [
                'type' => 'text',
                'name' => 'landmark',
                'label' => 'Ponto de referência',
                'description' => 'Por exemplo: em frente à farmácia.',
                'maxLength' => 255,
            ],
            ['type' => 'hidden', 'name' => 'latitude'],
            ['type' => 'hidden', 'name' => 'longitude'],
            ['type' => 'hidden', 'name' => 'location_accuracy'],
            $this->uploadField('photos', 'Fotografias', Uploads::IMAGES, (int)Configure::read('Issues.maxPhotoBytes'), (int)Configure::read('Issues.maxPhotos'), [
                'choose' => 'Escolher fotografias',
                'icon' => 'image',
                'hint' => sprintf('Até %d fotografias (%s, até %d MB cada). Evite que se vejam caras ou matrículas.', (int)Configure::read('Issues.maxPhotos'), Uploads::typeList(Uploads::IMAGES), intdiv((int)Configure::read('Issues.maxPhotoBytes'), 1024 * 1024)),
            ]),
            [
                'type' => 'text',
                'name' => 'reporter_name',
                'label' => 'O seu nome',
                'maxLength' => 150,
                'required' => true,
                'attrs' => ['autocomplete' => 'name'],
            ],
            [
                'type' => 'email',
                'name' => 'reporter_email',
                'label' => 'O seu email',
                'description' => 'Enviamos-lhe um link para confirmar e acompanhar a ocorrência.',
                'required' => true,
                'attrs' => ['autocomplete' => 'email', 'inputmode' => 'email', 'spellcheck' => 'false'],
            ],
        ]);
    }

}
