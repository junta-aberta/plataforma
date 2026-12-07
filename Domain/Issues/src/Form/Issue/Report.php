<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Issues\Form\Issue;

use App\Core\Streets\StreetList;
use App\Form\App;
use Nata\Core\Configure;

/**
 * Reporting an issue (public page /ocorrencias/nova).
 *
 * A plain multipart POST (it carries photos): the file input is in the
 * template and is read by App\Core\Files\Uploads. The location of the device
 * comes in the hidden fields, filled by public/js/junta-aberta.js when the
 * person presses "Usar a minha localização".
 */
class Report extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->ajax(false);
        $this->allowFiles(true);

        $this->elements()->loadAll([
            $this->fieldFormError(),
            [
                'type' => 'select',
                'name' => 'category',
                'label' => 'Tipo de problema',
                'required' => true,
                'placeholder' => 'Escolha…',
                'options' => (array)Configure::read('Issues.categories'),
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
                'label' => 'Local',
                'description' => 'Rua e número mais próximo, ou o nome do sítio.',
                'maxLength' => 255,
                'required' => true,
                'attrs' => ['autocomplete' => 'street-address'] + StreetList::inputAttributes(),
            ],
            [
                'type' => 'text',
                'name' => 'landmark',
                'label' => 'Ponto de referência',
                'description' => 'Opcional. Por exemplo: em frente à farmácia.',
                'maxLength' => 255,
            ],
            ['type' => 'hidden', 'name' => 'latitude'],
            ['type' => 'hidden', 'name' => 'longitude'],
            ['type' => 'hidden', 'name' => 'location_accuracy'],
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
