<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pharmacies\Form\PharmacySettings;

use App\Form\App;

/**
 * Where the schedule of the shifts comes from (management area), shown on the
 * public page: the name of the source and its address.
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
                'name' => 'source_name',
                'label' => 'Origem da escala',
                'description' => 'Quem publica a escala dos turnos. Por exemplo: escala publicada pela Administração Regional de Saúde.',
                'maxLength' => 200,
            ],
            [
                'type' => 'text',
                'name' => 'source_url',
                'label' => 'Endereço da escala',
                'description' => 'Opcional. Endereço completo, começado por https://',
                'maxLength' => 255,
                'attrs' => ['inputmode' => 'url', 'spellcheck' => 'false'],
            ],
        ]);
    }

}
