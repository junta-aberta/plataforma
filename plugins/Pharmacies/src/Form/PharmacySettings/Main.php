<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Form\PharmacySettings;

use App\Form\App;

/**
 * The schedule's settings (management area), shown on the public page: where
 * it comes from, the point of the junta (for the distances) and the advice
 * above the Linha 1400.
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
            [
                'type' => 'text',
                'name' => 'source_name',
                'label' => 'Origem da escala',
                'description' => 'Por exemplo: escala de turnos das farmácias do concelho.',
                'tooltip' => 'Quem publica a escala dos turnos. Aparece no fim da página, com o dia em que a escala foi atualizada.',
                'maxLength' => 200,
            ],
            [
                'type' => 'text',
                'name' => 'source_url',
                'label' => 'Endereço da escala',
                'description' => 'Endereço completo, começado por https://',
                'maxLength' => 255,
                'attrs' => ['inputmode' => 'url', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'text',
                'name' => 'junta_latitude',
                'label' => 'Latitude da junta',
                'description' => 'Por exemplo: 41,4421.',
                'tooltip' => 'O ponto de onde se mede a distância a cada farmácia («a 300 m da junta»). Sem ele, conta o centro do mapa da freguesia. Pode colar a latitude e a longitude juntas.',
                'attrs' => ['inputmode' => 'decimal', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'text',
                'name' => 'junta_longitude',
                'label' => 'Longitude da junta',
                'description' => 'Por exemplo: -8,2961.',
                'attrs' => ['inputmode' => 'decimal', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'textarea',
                'name' => 'night_advice',
                'label' => 'Aviso antes da Linha 1400',
                'description' => 'Sem texto: «Antes de ir à noite, ligue para confirmar. A escala pode mudar.»',
                'rows' => 2,
            ],
        ]);
    }

}
