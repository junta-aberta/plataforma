<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Orgaos\Form\OfficeTerm;

use App\Form\App;

/**
 * A term of office (management area): name, start and end. A new term can
 * start with a copy of the members of the current one (re-elections).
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
                'label' => 'Nome do mandato',
                'description' => 'Por exemplo: 2025–2029.',
                'maxLength' => 60,
                'required' => true,
            ],
            [
                'type' => 'date',
                'name' => 'starts_on',
                'label' => 'Início',
                'description' => 'Data da instalação dos órgãos.',
                'tooltip' => 'O mandato mais recente já iniciado é o que aparece no site.',
                'required' => true,
                'prepend' => false,
            ],
            [
                'type' => 'date',
                'name' => 'ends_on',
                'label' => 'Fim',
                'description' => 'Opcional.',
                'prepend' => false,
            ],
            [
                'type' => 'checkbox',
                'name' => 'copy_members',
                'label' => 'Membros',
                'options' => [1 => 'Começar com uma cópia dos membros do mandato atual'],
            ],
        ]);
    }

}
