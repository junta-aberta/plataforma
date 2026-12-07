<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Form\Burial;

use App\Form\App;
use Domain\Cemetery\Model\Table\CemeteryBurials;

/**
 * A person buried in a plot (management area): the inhumation and, later,
 * the exhumation or transfer.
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
                'name' => 'deceased_name',
                'label' => 'Nome da pessoa falecida',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'date',
                'name' => 'born_on',
                'label' => 'Data de nascimento',
                'prepend' => false,
            ],
            [
                'type' => 'date',
                'name' => 'died_on',
                'label' => 'Data de óbito',
                'prepend' => false,
            ],
            [
                'type' => 'date',
                'name' => 'buried_on',
                'label' => 'Data da inumação',
                'required' => true,
                'prepend' => false,
            ],
            [
                'type' => 'text',
                'name' => 'funeral_home',
                'label' => 'Agência funerária',
                'maxLength' => 150,
            ],
            [
                'type' => 'select',
                'name' => 'removal_kind',
                'label' => 'Saída da sepultura',
                'description' => 'Só depois de uma exumação ou de uma trasladação.',
                'placeholder' => 'Continua sepultada',
                'options' => CemeteryBurials::REMOVALS,
            ],
            [
                'type' => 'date',
                'name' => 'removed_on',
                'label' => 'Data da exumação ou da trasladação',
                'prepend' => false,
            ],
            [
                'type' => 'text',
                'name' => 'destination',
                'label' => 'Destino',
                'description' => 'Por exemplo: ossário n.º 4, ou o cemitério para onde foi trasladada.',
                'maxLength' => 255,
            ],
            [
                'type' => 'textarea',
                'name' => 'notes',
                'label' => 'Notas',
                'maxLength' => 2000,
                'rows' => 3,
            ],
        ]);
    }

}
