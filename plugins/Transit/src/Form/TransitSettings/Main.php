<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Transit\Form\TransitSettings;

use App\Form\App;
use Transit\Service\TransitImport;

/**
 * The networks of the freguesia (management area): any of the networks
 * offered (Transit.networks), buses and trains together.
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
            [
                'type' => 'checkbox',
                'name' => 'networks',
                'label' => 'Redes de autocarros e comboios',
                'tooltip' => 'Pode escolher várias: por exemplo, os autocarros do concelho e os comboios. Só aparecem as redes cujos horários são publicados em dados abertos. Retirar uma rede apaga as paragens escolhidas nela.',
                'options' => array_map(fn (array $network): string => (string)$network['label'], TransitImport::networks()),
                'required' => false,
            ],
            // Without it, a form with no network ticked would never be submitted.
            ['type' => 'hidden', 'name' => 'confirm', 'value' => 1, 'readOnly' => true],
        ]);
    }

}
