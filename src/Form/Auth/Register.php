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
 * "Criar conta ou recuperar o acesso": name and email (App\Core\Auth\Registration).
 */
class Register extends App {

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
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'maxLength' => 150,
                'required' => true,
                'attrs' => ['autocomplete' => 'name'],
            ],
            $this->fieldLoginEmail(),
        ]);
    }

}
