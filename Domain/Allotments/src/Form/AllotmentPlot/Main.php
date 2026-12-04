<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Form\AllotmentPlot;

use App\Form\App;

/**
 * Plots of a garden (management area): one per line, "code; area in m²".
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
                'type' => 'textarea',
                'name' => 'plots',
                'label' => 'Talhões',
                'description' => 'Um por linha: o código e, depois de um ponto e vírgula, a área em m² (opcional). Por exemplo: 12; 50. Os talhões que já existem não se repetem.',
                'maxLength' => 10000,
                'rows' => 8,
                'required' => true,
            ],
        ]);
    }

}
