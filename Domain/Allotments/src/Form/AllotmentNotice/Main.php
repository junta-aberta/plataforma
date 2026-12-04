<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Form\AllotmentNotice;

use App\Form\App;

/**
 * A notice emailed to the holders of the plots of a garden (management area).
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
                'name' => 'subject',
                'label' => 'Assunto',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'message',
                'label' => 'Mensagem',
                'description' => 'Separe os parágrafos com uma linha em branco.',
                'maxLength' => 5000,
                'rows' => 6,
                'required' => true,
            ],
        ]);
    }

}
