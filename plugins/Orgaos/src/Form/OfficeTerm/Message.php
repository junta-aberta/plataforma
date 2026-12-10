<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Orgaos\Form\OfficeTerm;

use App\Form\App;

/**
 * The president's message of a term (management area): the text and whether
 * it appears on the home page.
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
            [
                'type' => 'textarea',
                'name' => 'president_message',
                'label' => 'Mensagem',
                'description' => 'Texto simples: separe os parágrafos com uma linha em branco.',
                'tooltip' => 'Aparece completa na página dos órgãos da freguesia, assinada pelo presidente da junta. Na página inicial aparece só o primeiro parágrafo, com a ligação para o resto.',
                'maxLength' => 6000,
                'rows' => 12,
                'required' => false,
            ],
            [
                'type' => 'checkbox',
                'name' => 'president_message_on_home',
                'label' => '',
                'description' => 'O primeiro parágrafo, com a fotografia e o nome do presidente.',
                'options' => [1 => 'Mostrar na página inicial'],
                'multiple' => false,
                'required' => false,
                'layout' => 'checkbox_described',
            ],
        ]);
    }

}
