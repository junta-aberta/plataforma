<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Form\ServiceField;

use App\Form\App;
use Services\Model\Table\ServiceFields;

/**
 * A field of the online form of a service (management area).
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
                'type' => 'text',
                'name' => 'label',
                'label' => 'Pergunta',
                'description' => 'Por exemplo: NIF, Data de nascimento, Escola.',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'type',
                'label' => 'Tipo de resposta',
                'required' => true,
                'options' => ServiceFields::TYPES,
            ],
            [
                'type' => 'textarea',
                'name' => 'options',
                'label' => 'Opções',
                'description' => 'Só para «Escolha de uma opção»: uma por linha.',
                'maxLength' => 2000,
                'rows' => 4,
            ],
            [
                'type' => 'text',
                'name' => 'description',
                'label' => 'Ajuda',
                'description' => 'Aparece por baixo da pergunta, como este texto.',
                'maxLength' => 255,
            ],
            [
                'type' => 'select',
                'name' => 'condition',
                'label' => 'Perguntar só quando',
                'tooltip' => 'Uma pergunta de um só caso: aparece quando outra pergunta deste serviço tem a resposta escolhida. Sem JavaScript, aparece sempre, com esta indicação.',
                'options' => ['' => 'Sempre'] + (array)$this->config('conditions'),
            ],
            [
                'type' => 'checkbox',
                'name' => 'required',
                'label' => 'Resposta',
                'options' => [1 => 'Obrigatória'],
            ],
        ]);
    }

}
