<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Platform;

use App\Form\App;
use App\Form\Traits\AuthTrait;

/**
 * First step of the login of a platform administrator: email and password, with
 * the region of the single failure message.
 */
class Login extends App {

    use AuthTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            $this->fieldFormError(),
            $this->fieldLoginEmail(),
            $this->fieldCurrentPassword(),
        ]);
    }

}
