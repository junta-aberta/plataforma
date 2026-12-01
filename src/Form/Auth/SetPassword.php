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
 * Setting the password through a single-use link: the new password and its
 * confirmation, with the account's email as the hidden username (for password
 * managers). The controller passes the email in the form's data.
 */
class SetPassword extends App {

    use AuthTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            $this->fieldUsername(),
            $this->fieldNewPassword(),
            $this->fieldNewPassword([
                'name' => 'password_confirmation',
                'label' => 'Repita a palavra-passe',
            ]),
        ]);
    }

}
