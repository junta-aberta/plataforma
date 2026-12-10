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
use Issues\Service\ReportSteps;
use LogicException;
use Nata\Core\Configure;

/**
 * Reporting an issue (public pages /ocorrencias/nova…), one step at a time
 * (option `step`, Issues\Service\ReportSteps): each step loads only its
 * elements.
 *
 * Sent by AJAX like the other forms, with the photos (review step) in an
 * upload field (without JavaScript, a multipart POST with its file input),
 * read by App\Core\Files\Uploads. The location comes in the hidden fields
 * of the first step: filled by public/js/junta-aberta.js when the person
 * presses "Usar a minha localização", or by public/js/street-map.js when they
 * place the pin on the map (the freguesia's map, when it has one).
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

        $step = (string)$this->config('step');
        $elements = [];
        if ($step === ReportSteps::PLACE) {
            $elements = [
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
            ];
        } elseif ($step === ReportSteps::PROBLEM) {
            $elements = [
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
            ];
        } elseif ($step === ReportSteps::CONTACT) {
            $elements = [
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
            ];
        } elseif ($step === ReportSteps::REVIEW) {
            $elements = [
                $this->uploadField('photos', 'Fotografias', Uploads::IMAGES, (int)Configure::read('Issues.maxPhotoBytes'), (int)Configure::read('Issues.maxPhotos'), [
                    'choose' => 'Escolher fotografias',
                    'icon' => 'image',
                    'hint' => sprintf('Até %d fotografias (%s, até %d MB cada). Evite que se vejam caras ou matrículas.', (int)Configure::read('Issues.maxPhotos'), Uploads::typeList(Uploads::IMAGES), intdiv((int)Configure::read('Issues.maxPhotoBytes'), 1024 * 1024)),
                ]),
                // The review may be sent without photos: a field that is always there.
                ['type' => 'hidden', 'name' => 'confirm', 'value' => 1, 'readOnly' => true],
            ];
        } else {
            throw new LogicException('Unknown step of the issue report: ' . $step);
        }
        $this->elements()->loadAll($elements);
    }

}
