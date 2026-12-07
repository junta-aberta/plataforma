<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Form\Plot;

use App\Form\App;
use Domain\Cemetery\Model\Table\CemeteryPlots;
use Nata\ORM\TableRegistry;

/**
 * A plot of a cemetery (management area): cemetery, section, number, type,
 * status and notes.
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
                'name' => 'cemetery_id',
                'label' => 'Cemitério',
                'required' => true,
                'placeholder' => 'Escolha…',
                'options' => TableRegistry::get('Cemetery.Cemeteries')->names(),
            ],
            [
                'type' => 'text',
                'name' => 'section',
                'label' => 'Talhão, quadra ou rua',
                'description' => 'Opcional. Como está marcado no cemitério, por exemplo: Talhão B.',
                'maxLength' => 60,
            ],
            [
                'type' => 'text',
                'name' => 'number',
                'label' => 'Número',
                'maxLength' => 20,
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'type',
                'label' => 'Tipo',
                'required' => true,
                'options' => CemeteryPlots::TYPES,
            ],
            [
                'type' => 'select',
                'name' => 'status',
                'label' => 'Estado',
                'description' => 'Passa a «Ocupada» ao registar uma inumação numa sepultura livre.',
                'required' => true,
                'options' => CemeteryPlots::STATUSES,
            ],
            [
                'type' => 'textarea',
                'name' => 'notes',
                'label' => 'Notas',
                'description' => 'Só para a junta.',
                'maxLength' => 2000,
                'rows' => 3,
            ],
        ]);
    }

}
