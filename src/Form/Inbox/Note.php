<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Inbox;

use App\Form\App;

/**
 * An internal note on the page of a request: only the junta sees it, in the
 * history.
 */
class Note extends App {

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
                'name' => 'body',
                'label' => 'Nota para a equipa da junta',
                'description' => 'O freguês não vê as notas internas.',
                'required' => true,
                'maxLength' => 4000,
                'rows' => 4,
            ],
        ]);
    }

}
