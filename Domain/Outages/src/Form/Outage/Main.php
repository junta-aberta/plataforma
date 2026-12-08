<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Outages\Form\Outage;

use App\Form\App;
use Domain\Outages\Model\Table\Outages;

/**
 * A planned outage (management area).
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
                'type' => 'select',
                'name' => 'kind',
                'label' => 'O que é cortado',
                'required' => true,
                'options' => Outages::KINDS,
            ],
            [
                'type' => 'textarea',
                'name' => 'area',
                'label' => 'Zonas afetadas',
                'description' => 'As ruas, os lugares ou os códigos postais, como a entidade os indica.',
                'maxLength' => 5000,
                'rows' => 3,
                'required' => true,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'starts_at',
                'label' => 'Início',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
                'required' => true,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'ends_at',
                'label' => 'Fim previsto',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
            [
                'type' => 'text',
                'name' => 'operator',
                'label' => 'Entidade',
                'description' => 'Quem faz o corte. Por exemplo: E-REDES, serviços municipalizados.',
                'maxLength' => 150,
            ],
            [
                'type' => 'text',
                'name' => 'source_url',
                'label' => 'Ligação para o aviso da entidade',
                'maxLength' => 255,
                'attrs' => ['inputmode' => 'url', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'textarea',
                'name' => 'notes',
                'label' => 'Notas',
                'description' => 'Por exemplo: o motivo, os cuidados a ter, onde há água durante o corte.',
                'maxLength' => 5000,
                'rows' => 3,
            ],
            [
                'type' => 'checkbox',
                'name' => 'published',
                'label' => 'Publicação',
                'options' => [1 => 'Visível no site'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'notify',
                'label' => 'Aviso por email',
                'options' => [1 => 'Enviar por email às pessoas inscritas (só uma vez por corte)'],
            ],
        ]);
    }

}
