<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Events\Form\Event;

use App\Core\Files\Photos;
use App\Form\App;
use App\Form\Traits\ImageFieldsTrait;
use Nata\Core\Configure;

/**
 * Create and edit an event of the agenda (management area). The dates are
 * typed in Lisbon time and stored in UTC.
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
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'kind',
                'label' => 'Tipo',
                'tooltip' => 'Um serviço com data é um serviço da junta num dia marcado, por exemplo a recolha de monos.',
                'options' => (array)Configure::read('Events.kinds'),
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'location',
                'label' => 'Local',
                'maxLength' => 200,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'starts_at',
                'label' => 'Início',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
                'required' => true,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'ends_at',
                'label' => 'Fim',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'description' => 'Separe os parágrafos com uma linha em branco.',
                'rows' => 8,
            ],
        ], $this->fieldsPhotos(Photos::MAX)));
    }

}
