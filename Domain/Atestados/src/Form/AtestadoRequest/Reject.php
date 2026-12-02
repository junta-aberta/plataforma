<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Atestados\Form\AtestadoRequest;

use App\Form\App;

/**
 * Refusing an atestado request (management area): the reason, sent to the fregues.
 */
class Reject extends App {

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
                'type' => 'textarea',
                'name' => 'reason',
                'label' => 'Motivo',
                'description' => 'Enviado ao freguês por email. Diga o que falta ou o que pode fazer.',
                'maxLength' => 2000,
                'rows' => 4,
                'required' => true,
            ],
        ]);
    }

}
