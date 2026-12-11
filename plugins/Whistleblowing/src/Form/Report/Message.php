<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Form\Report;

use App\Form\App;

/**
 * A message on a report, from whoever reported or from the junta (option
 * `mode` 'staff').
 */
class Message extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $staff = $this->config('mode') === 'staff';
        $this->elements()->loadAll([
            [
                'type' => 'textarea',
                'name' => 'body',
                'label' => $staff ? 'Mensagem para quem denunciou' : 'Mensagem para a junta',
                'description' => $staff ? 'Por exemplo, um pedido de mais informação. Quem denunciou lê-a com a referência e a chave.' : 'Mais informação, uma correção ou uma pergunta.',
                'maxLength' => 10000,
                'rows' => 5,
                'required' => true,
            ],
        ]);
    }

}
