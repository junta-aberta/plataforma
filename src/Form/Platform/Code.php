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
 * Second factor of a platform administrator: the code of the authenticator app
 * (or a recovery code), in the verification and in the 2FA setup.
 */
class Code extends App {

    use AuthTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            $this->fieldOneTimeCode(),
        ]);
    }

}
