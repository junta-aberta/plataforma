<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace AcaoSocial\Form\Support;

use AcaoSocial\Model\Table\AcaoSocialSupports;
use App\Form\App;

/**
 * A support given to a household.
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
            ['type' => 'select', 'name' => 'kind', 'label' => 'Apoio', 'options' => ['' => 'Escolha…'] + AcaoSocialSupports::KINDS, 'required' => true],
            ['type' => 'date', 'name' => 'given_on', 'label' => 'Dia', 'required' => true, 'prepend' => false],
            ['type' => 'text', 'name' => 'description', 'label' => 'Descrição', 'description' => 'Ex.: cabaz de dezembro.', 'maxLength' => 255, 'required' => false],
            ['type' => 'text', 'name' => 'amount', 'label' => 'Valor (€)', 'maxLength' => 12, 'required' => false, 'attrs' => ['inputmode' => 'decimal']],
        ]);
    }

}
