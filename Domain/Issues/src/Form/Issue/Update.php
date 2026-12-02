<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Issues\Form\Issue;

use App\Form\App;
use Domain\Issues\Model\Table\Issues;

/**
 * Follow-up of an issue by the junta (management area): status, answer to the
 * reporter and internal notes.
 */
class Update extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $statusOptions = [];
        foreach (Issues::MANAGED_STATUSES as $status) {
            $statusOptions[$status] = Issues::STATUS_LABELS[$status];
        }

        $this->elements()->loadAll([
            $this->fieldFormError(),
            [
                'type' => 'select',
                'name' => 'status',
                'label' => 'Estado',
                'required' => true,
                'options' => $statusOptions,
            ],
            [
                'type' => 'textarea',
                'name' => 'response',
                'label' => 'Resposta a quem reportou',
                'description' => 'Enviada por email quando muda, com o estado. Fica visível na página de acompanhamento.',
                'maxLength' => 2000,
                'rows' => 4,
            ],
            [
                'type' => 'textarea',
                'name' => 'internal_notes',
                'label' => 'Notas internas',
                'description' => 'Só para a junta.',
                'maxLength' => 4000,
                'rows' => 4,
            ],
        ]);
    }

}
