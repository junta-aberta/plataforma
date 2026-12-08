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
 * time and stored in UTC; all are optional. When what the notice announces
 * happens (occurs_from, occurs_until) is distinct from when the notice is
 * published (starts_at, ends_at).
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
                'name' => 'occurs_from',
                'label' => 'Quando acontece: início',
                'description' => 'O dia e a hora do que o aviso anuncia (por exemplo, do corte de água), em destaque no aviso. Vazio se o aviso não tem data.',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'occurs_until',
                'label' => 'Quando acontece: fim',
                'description' => 'Vazio se é um só momento.',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'starts_at',
                'label' => 'Publicar desde',
                'description' => 'Quando o aviso aparece no site. Vazio: desde já.',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'ends_at',
                'label' => 'Publicar até',
                'description' => 'Quando o aviso deixa de aparecer no site. Vazio: até ser apagado.',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
        ]);
    }

}
