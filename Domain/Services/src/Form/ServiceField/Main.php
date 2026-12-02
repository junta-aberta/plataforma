<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Form\ServiceField;

use App\Form\App;
use Domain\Services\Model\Table\ServiceFields;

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
            $this->fieldFormError(),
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
                'description' => 'Opcional. Aparece por baixo da pergunta, como este texto.',
                'maxLength' => 255,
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
