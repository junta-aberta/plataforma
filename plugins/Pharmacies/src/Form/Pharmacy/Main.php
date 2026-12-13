<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Form\Pharmacy;

use App\Form\App;

/**
 * Create and edit a pharmacy of the concelho's schedule (management area).
 * The opening hours of the week have their own page (/:id/horario).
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
                'name' => 'name',
                'label' => 'Nome',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'short_name',
                'label' => 'Nome curto',
                'description' => 'Por exemplo: Farmácia Central.',
                'tooltip' => 'Aparece na barra «agora», no topo de todas as páginas, onde o nome completo não cabe. Sem ele, aparece o nome.',
                'maxLength' => 80,
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Morada',
                'maxLength' => 255,
            ],
            [
                'type' => 'text',
                'name' => 'freguesia',
                'label' => 'Freguesia, se não for esta',
                'description' => 'Por exemplo: Airão Santa Maria.',
                'tooltip' => 'A escala é do concelho: a farmácia de serviço pode ser noutra freguesia. Deixe em branco para uma farmácia desta freguesia; só essas aparecem na lista das farmácias da freguesia.',
                'maxLength' => 120,
            ],
            [
                'type' => 'text',
                'name' => 'latitude',
                'label' => 'Latitude',
                'description' => 'Por exemplo: 41,4421.',
                'tooltip' => 'Para a distância à junta, o mapa e «Como chegar». Pode colar a latitude e a longitude juntas, como o Google Maps as copia.',
                'attrs' => ['inputmode' => 'decimal', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'text',
                'name' => 'longitude',
                'label' => 'Longitude',
                'description' => 'Por exemplo: -8,2961.',
                'attrs' => ['inputmode' => 'decimal', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'maxLength' => 60,
                'attrs' => ['inputmode' => 'tel'],
            ],
            [
                'type' => 'text',
                'name' => 'night_note',
                'label' => 'Atendimento à noite',
                'description' => 'Por exemplo: à noite, o atendimento pode ser feito ao postigo.',
                'tooltip' => 'Aparece com o turno quando a farmácia está de serviço.',
                'maxLength' => 255,
            ],
        ]);
    }

}
