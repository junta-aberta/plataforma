<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Events\Form\Event;

use App\Form\App;
use Nata\Core\Configure;

/**
 * Create and edit an event of the agenda (management area). The dates are
 * typed in Lisbon time and stored in UTC.
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            $this->fieldFormError(),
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
                'description' => 'Opcional.',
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
        ]);
    }

}
