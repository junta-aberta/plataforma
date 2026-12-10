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
 * The bus network of the freguesia (management area): one of the networks
 * offered (Transit.networks).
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
                'type' => 'select',
                'name' => 'network',
                'label' => 'Rede de autocarros',
                'tooltip' => 'Só aparecem as redes cujos horários são publicados com uma licença que permite mostrá-los aqui. Mudar de rede apaga as paragens escolhidas.',
                'options' => ['' => 'Nenhuma'] + array_map(fn (array $network): string => (string)$network['label'], TransitImport::networks()),
                'required' => false,
            ],
        ]);
    }

}
