<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Form\MarketStall;

use App\Form\App;

/**
 * Stalls of a market (management area): one per line, "code; description".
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
                'type' => 'textarea',
                'name' => 'stalls',
                'label' => 'Bancas',
                'description' => 'Uma por linha: o código marcado no chão e, depois de um ponto e vírgula, a descrição. Por exemplo: A1; 3 × 3 m, com eletricidade. As bancas que já existem não se repetem.',
                'maxLength' => 10000,
                'rows' => 8,
                'required' => true,
            ],
        ]);
    }

}
