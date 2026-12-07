<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Directory\Form\DirectoryEntry;

use App\Form\App;
use Nata\Core\Configure;

/**
 * Create and edit an entry of the directory (management area).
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
                'type' => 'select',
                'name' => 'category',
                'label' => 'Categoria',
                'required' => true,
                'placeholder' => 'Escolha…',
                'options' => (array)Configure::read('Directory.categories'),
            ],
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'description' => 'Opcional. Uma frase sobre o que é ou o que faz.',
                'maxLength' => 500,
                'rows' => 2,
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Morada',
                'maxLength' => 255,
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'maxLength' => 60,
                'attrs' => ['inputmode' => 'tel'],
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
            ],
            [
                'type' => 'text',
                'name' => 'website',
                'label' => 'Site',
                'description' => 'Endereço completo, começado por https://',
                'maxLength' => 255,
                'attrs' => ['inputmode' => 'url', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'text',
                'name' => 'opening_hours',
                'label' => 'Horário',
                'description' => 'Opcional. Por exemplo: dias úteis, 9h00–19h00.',
                'maxLength' => 255,
            ],
            [
                'type' => 'text',
                'name' => 'position',
                'label' => 'Ordem',
                'description' => 'Número: os mais baixos aparecem primeiro na categoria.',
                'attrs' => ['inputmode' => 'numeric', 'pattern' => '[0-9]*', 'maxlength' => '4'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'on_home',
                'label' => 'Página inicial',
                'options' => [1 => 'Mostrar em «Contactos úteis» na página inicial'],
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
