<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Form\Cemetery;

use App\Form\App;

/**
 * A cemetery (management area): name, address, opening hours, description,
 * whether people can look up where someone is buried, and visibility.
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
                'name' => 'name',
                'label' => 'Nome',
                'description' => 'Por exemplo: Cemitério de Vale Exemplo.',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Morada',
                'maxLength' => 255,
            ],
            [
                'type' => 'textarea',
                'name' => 'opening_hours',
                'label' => 'Horário',
                'description' => 'Uma linha por período. Por exemplo: Todos os dias: 8h00–18h00 (no inverno até às 17h00).',
                'maxLength' => 1000,
                'rows' => 3,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Informação',
                'description' => 'Regras de visita, contactos do coveiro, como pedir uma inumação. Separe os parágrafos com uma linha em branco.',
                'maxLength' => 4000,
                'rows' => 5,
            ],
            [
                'type' => 'checkbox',
                'name' => 'search_enabled',
                'label' => 'Pesquisa no site',
                'description' => 'Qualquer pessoa pode procurar pelo nome onde está sepultado alguém: aparecem o nome, os anos de nascimento e de morte e a sepultura. Os titulares das concessões nunca aparecem.',
                'options' => [1 => 'Permitir procurar onde está sepultada uma pessoa'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'published',
                'label' => 'Publicação',
                'options' => [1 => 'Visível no site'],
            ],
        ]);
    }

}
