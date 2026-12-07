<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Platform;

use App\Core\Features\Features as FeatureList;
use App\Form\App;

/**
 * Modules of a freguesia (/freguesias/:id/modulos of the platform host): the checked ones
 * are enabled, the others disabled. A hidden marker makes the form "submitted"
 * also with every box unchecked.
 */
class Features extends App {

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
                'type' => 'hidden',
                'name' => 'confirm',
                'value' => 1,
                'readOnly' => true,
            ],
            [
                'type' => 'checkbox',
                'name' => 'features',
                'label' => 'Módulos ativos',
                'description' => 'Um módulo desativado desaparece do site e da gestão, mas os seus conteúdos ficam guardados: voltam se o ativar de novo.',
                'multiple' => true,
                'options' => FeatureList::available(),
            ],
        ]);
    }

}
