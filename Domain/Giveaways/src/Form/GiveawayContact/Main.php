<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Giveaways\Form\GiveawayContact;

use App\Form\App;

/**
 * The message of a resident who wants an offered object (page of the offer).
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
                'name' => 'message',
                'label' => 'Mensagem',
                'description' => 'Vai por email para quem oferece, com o seu nome e o seu email para lhe responder.',
                'maxLength' => 2000,
                'rows' => 4,
                'required' => true,
            ],
        ]);
    }

}
