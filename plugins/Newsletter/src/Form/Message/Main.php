<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Newsletter\Form\Message;

use App\Form\App;

/**
 * A message of the junta to the subscribers (management area): the list it
 * goes to, the subject, the text and, optionally, the page its button opens.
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
            [
                'type' => 'radio',
                'name' => 'list',
                'label' => 'Para quem',
                'options' => [
                    'newsletter' => 'Inscritos na newsletter',
                    'alerts' => 'Inscritos nos alertas (só para o que é urgente)',
                ],
                'required' => true,
                'label.optional' => false,
            ],
            [
                'type' => 'text',
                'name' => 'subject',
                'label' => 'Assunto',
                'description' => 'Curto e claro: «Recolha de monstros no sábado, 19 de dezembro».',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'body',
                'label' => 'Mensagem',
                'description' => 'Texto simples. Separe os parágrafos com uma linha em branco.',
                'tooltip' => 'No fim, cada email leva sozinho a razão por que a pessoa o recebe e o link para deixar de receber.',
                'maxLength' => 8000,
                'rows' => 10,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'url',
                'label' => 'Página do site para o botão «Ver no site»',
                'description' => 'O endereço de uma página da freguesia, como /noticias/recolha-de-monstros.',
                'maxLength' => 255,
                'attrs' => ['spellcheck' => 'false'],
            ],
        ]);
    }

}
