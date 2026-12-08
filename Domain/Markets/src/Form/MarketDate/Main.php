<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Form\MarketDate;

use App\Form\App;

/**
 * A day of a market (management area).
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
                'type' => 'datetimelocal',
                'name' => 'starts_at',
                'label' => 'Início',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
                'required' => true,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'ends_at',
                'label' => 'Fim',
                'description' => 'Opcional.',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
            [
                'type' => 'text',
                'name' => 'notes',
                'label' => 'Nota',
                'description' => 'Opcional. Por exemplo: edição de Natal, com animação.',
                'maxLength' => 255,
            ],
        ]);
    }

}
