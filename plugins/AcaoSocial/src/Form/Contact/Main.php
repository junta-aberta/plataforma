<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace AcaoSocial\Form\Contact;

use AcaoSocial\Model\Table\AcaoSocialContacts;
use App\Form\App;

/**
 * A contact with a household: a meeting, a home visit, a call or a referral.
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
            ['type' => 'select', 'name' => 'kind', 'label' => 'Contacto', 'options' => AcaoSocialContacts::KINDS, 'required' => true],
            ['type' => 'date', 'name' => 'happened_on', 'label' => 'Dia', 'required' => true, 'prepend' => false],
            ['type' => 'textarea', 'name' => 'notes', 'label' => 'Notas', 'maxLength' => 5000, 'rows' => 4, 'required' => true],
        ]);
    }

}
