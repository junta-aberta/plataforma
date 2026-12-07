<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Outages\Form\EredesSettings;

use App\Form\App;

/**
 * Where the outages of E-REDES come from (management area): the concelho and
 * the freguesia as E-REDES writes them. The freguesia has suggestions (the
 * datalist "eredes-parishes", written by the template).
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
            $this->fieldFormError(),
            [
                'type' => 'text',
                'name' => 'municipality',
                'label' => 'Concelho',
                'description' => 'Como a E-REDES o escreve. Por exemplo: Guimarães.',
                'maxLength' => 100,
            ],
            [
                'type' => 'text',
                'name' => 'parish',
                'label' => 'Freguesia',
                'description' => 'O nome oficial, como a E-REDES o escreve. Por exemplo: União das freguesias de Abação e Gémeos. Deixe vazio para não importar.',
                'maxLength' => 200,
                'attrs' => ['list' => 'eredes-parishes', 'autocomplete' => 'off'],
            ],
        ]);
    }

}
