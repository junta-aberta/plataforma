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
 * Login of a tenant account: email and password, with the region of the single
 * failure message.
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
