<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Requests\Form\ContactRequest;

use App\Form\App;
use Domain\Requests\Model\Table\ContactRequests;

/**
 * Answer of the junta to a message (management area): status, answer to the
 * sender and internal notes.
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
        foreach (ContactRequests::MANAGED_STATUSES as $status) {
            $statusOptions[$status] = ContactRequests::STATUS_LABELS[$status];
        }

        $this->elements()->loadAll([
            $this->fieldFormError(),
            [
                'type' => 'textarea',
                'name' => 'response',
                'label' => 'Resposta',
                'description' => 'Enviada por email quando muda, e visível no link de acompanhamento. Uma resposta marca o pedido como respondido.',
                'maxLength' => 5000,
                'rows' => 8,
            ],
            [
                'type' => 'select',
                'name' => 'status',
                'label' => 'Estado',
                'required' => true,
                'options' => $statusOptions,
            ],
            [
                'type' => 'textarea',
                'name' => 'internal_notes',
                'label' => 'Notas internas',
                'description' => 'Só para a junta.',
                'maxLength' => 4000,
                'rows' => 3,
            ],
        ]);
    }

}
