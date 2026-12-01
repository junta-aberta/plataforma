<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Notices\Form\Notice;

use App\Form\App;

/**
 * Create and edit a notice (management area). The dates are typed in Lisbon
 * time and stored in UTC; both are optional.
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
                'name' => 'title',
                'label' => 'Título',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'body',
                'label' => 'Texto',
                'description' => 'Separe os parágrafos com uma linha em branco.',
                'rows' => 8,
            ],
            [
                'type' => 'checkbox',
                'name' => 'urgent',
                'label' => 'Urgência',
                'options' => [1 => 'Aviso urgente (em destaque no topo da página inicial)'],
                'multiple' => false,
                'required' => false,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'starts_at',
                'label' => 'Em vigor desde',
                'description' => 'Vazio: desde já.',
                'timezone' => 'Europe/Lisbon',
                'format' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'ends_at',
                'label' => 'Em vigor até',
                'description' => 'Vazio: até ser apagado.',
                'timezone' => 'Europe/Lisbon',
                'format' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
        ]);
    }

}
