<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Inbox;

use App\Form\App;

/**
 * "Consultar um pedido" (/consultar-pedido): the follow-up code of a request
 * and the email it was made with.
 */
class Lookup extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            [
                'type' => 'text',
                'name' => 'code',
                'label' => 'Código do pedido',
                'description' => 'Está nos emails da junta sobre o pedido. Por exemplo: ABCDE-FGH23.',
                'maxLength' => 20,
                'required' => true,
                'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false', 'autocapitalize' => 'characters'],
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
                'description' => 'O email que usou no pedido.',
                'maxLength' => 254,
                'required' => true,
                'attrs' => ['autocomplete' => 'email', 'spellcheck' => 'false'],
            ],
        ]);
    }

}
