<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Form\NewsCategory;

use App\Form\App;

/**
 * Create and edit a category of the news (management area).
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
                'name' => 'name',
                'label' => 'Nome',
                'description' => 'Por exemplo «Festas e tradições», «Obras» ou «Ambiente».',
                'maxLength' => 80,
                'required' => true,
            ],
        ]);
    }

}
