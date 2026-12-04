<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Form\MarketNotice;

use App\Form\App;

/**
 * A notice emailed to the accepted vendors of a market (management area).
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
