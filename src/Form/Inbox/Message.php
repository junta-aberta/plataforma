<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Inbox;

use App\Form\App;

/**
 * A message of the junta to the person who asked, on the page of a request:
 * emailed when sent ("Enviar ao freguês") and kept in the history.
 */
class Message extends App {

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
                'label' => 'Mensagem para o freguês',
                'description' => 'Segue por email quando carregar em «Enviar ao freguês» e fica no histórico.',
                'required' => true,
                'maxLength' => 4000,
                'rows' => 4,
            ],
        ]);
    }

}
