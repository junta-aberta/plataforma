<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pharmacies\Form\Pharmacy;

use App\Form\App;

/**
 * Create and edit a pharmacy (management area).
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
                'name' => 'name',
                'label' => 'Nome',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Morada',
                'maxLength' => 255,
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'maxLength' => 60,
                'attrs' => ['inputmode' => 'tel'],
            ],
            [
                'type' => 'text',
                'name' => 'opening_hours',
                'label' => 'Horário',
                'description' => 'Opcional. Por exemplo: dias úteis, 9h00–19h00; sábados, 9h00–13h00.',
                'maxLength' => 255,
            ],
        ]);
    }

}
