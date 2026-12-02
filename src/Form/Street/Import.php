<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Street;

use App\Form\App;

/**
 * Import of a list of streets (management area): one street per line.
 */
class Import extends App {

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
                'name' => 'streets',
                'label' => 'Ruas',
                'description' => 'Uma rua por linha: nome; código postal; lugar (o código postal e o lugar são opcionais). Pode colar diretamente de uma folha de cálculo. As ruas que já estão na lista são ignoradas.',
                'maxLength' => 200000,
                'rows' => 14,
                'required' => true,
            ],
        ]);
    }

}
