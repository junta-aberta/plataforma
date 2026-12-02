<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Street;

use App\Form\App;

/**
 * Create and edit a street (management area).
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
                'description' => 'Como na lista oficial. Por exemplo: Rua da Escola.',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'postal_code',
                'label' => 'Código postal',
                'description' => 'Opcional. Formato 0000-000.',
                'maxLength' => 8,
                'attrs' => ['inputmode' => 'numeric', 'pattern' => '[0-9]{4}-[0-9]{3}', 'autocomplete' => 'off'],
            ],
            [
                'type' => 'text',
                'name' => 'locality',
                'label' => 'Lugar',
                'description' => 'Opcional.',
                'maxLength' => 100,
            ],
        ]);
    }

}
