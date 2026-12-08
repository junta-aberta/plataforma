<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Inventory\Form\InventoryEvent;

use App\Form\App;
use Domain\Inventory\Model\Table\InventoryEvents;

/**
 * A record of the history of an asset (management area).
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
                'type' => 'select',
                'name' => 'kind',
                'label' => 'Tipo',
                'required' => true,
                'options' => InventoryEvents::KINDS,
            ],
            [
                'type' => 'date',
                'name' => 'happened_on',
                'label' => 'Data',
                'prepend' => false,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'O que foi feito',
                'maxLength' => 5000,
                'rows' => 4,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'done_by',
                'label' => 'Por quem',
                'description' => 'Opcional. A empresa ou a pessoa.',
                'maxLength' => 150,
            ],
            [
                'type' => 'date',
                'name' => 'next_due_on',
                'label' => 'Próxima manutenção ou inspeção',
                'description' => 'Opcional.',
                'tooltip' => 'A gestão avisa quando a data se aproxima.',
                'prepend' => false,
            ],
        ]);
    }

}
