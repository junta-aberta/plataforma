<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pharmacies\Form\PharmacyShift;

use App\Form\App;
use Nata\ORM\TableRegistry;

/**
 * Create and edit a duty shift (management area).
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $pharmacies = [];
        foreach (TableRegistry::get('Pharmacies.Pharmacies')->byId() as $id => $pharmacy) {
            $pharmacies[$id] = (string)$pharmacy->name;
        }

        $this->elements()->loadAll([
            $this->fieldFormError(),
            [
                'type' => 'select',
                'name' => 'pharmacy_id',
                'label' => 'Farmácia',
                'required' => true,
                'placeholder' => 'Escolha…',
                'options' => $pharmacies,
            ],
            [
                'type' => 'date',
                'name' => 'starts_on',
                'label' => 'Primeiro dia',
                'required' => true,
                'prepend' => false,
            ],
            [
                'type' => 'date',
                'name' => 'ends_on',
                'label' => 'Último dia',
                'description' => 'Para um só dia, o mesmo que o primeiro.',
                'required' => true,
                'prepend' => false,
            ],
            [
                'type' => 'text',
                'name' => 'notes',
                'label' => 'Nota',
                'description' => 'Opcional. Por exemplo: serviço permanente das 9h00 às 9h00 do dia seguinte.',
                'maxLength' => 255,
            ],
        ]);
    }

}
