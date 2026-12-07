<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Auth;

use App\Form\App;
use App\Form\Traits\AuthTrait;

/**
 * The "Sair" button (tenants and platform): a form without visible fields,
 * with a hidden marker. The controller gives the action (/sair, on the tenant
 * hosts or on the platform host).
 */
class Logout extends App {

    use AuthTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            $this->fieldConfirm(),
        ]);
    }

}
