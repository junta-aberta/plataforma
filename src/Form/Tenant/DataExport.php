<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Tenant;

use App\Form\App;

/**
 * «Preparar a exportação» (/gestao/exportar): a POST with no data; the hidden
 * field is what makes the form "submitted".
 */
class DataExport extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            [
                'type' => 'hidden',
                'name' => 'confirm',
                'value' => 1,
                'readOnly' => true,
            ],
        ]);
    }

}
