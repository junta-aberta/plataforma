<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Form\PharmacyShift;

use App\Form\App;
use Nata\ORM\TableRegistry;

/**
 * Create and edit a duty shift (management area): the pharmacy and the
 * start and end of the shift, with the time (local; stored in UTC).
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $pharmacies = [];
        foreach (TableRegistry::get('Pharmacies.Pharmacies')->byId() as $id => $pharmacy) {
            $pharmacies[$id] = (string)$pharmacy->name . ($pharmacy->inFreguesia() ? '' : ' (' . $pharmacy->freguesia . ')');
        }

        $this->elements()->loadAll([
            [
                'type' => 'select',
                'name' => 'pharmacy_id',
                'label' => 'Farmácia',
                'required' => true,
                'options' => ['' => 'Escolha…'] + $pharmacies,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'starts_at',
                'label' => 'Início do turno',
                'description' => 'Por exemplo: domingo às 9h00.',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
                'required' => true,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'ends_at',
                'label' => 'Fim do turno',
                'description' => 'Por exemplo: o domingo seguinte às 9h00.',
                'tooltip' => 'O turno vai do início até ao fim, sem o incluir: um turno de domingo às 9h00 até ao domingo seguinte às 9h00 dura uma semana, e às 3h00 de segunda-feira a farmácia de serviço ainda é a desse turno.',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'notes',
                'label' => 'Nota',
                'description' => 'Por exemplo: aberta 24 horas.',
                'maxLength' => 255,
            ],
        ]);
    }

}
