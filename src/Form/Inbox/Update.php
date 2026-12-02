<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Inbox;

use App\Core\Inbox\Inbox;
use App\Core\Inbox\Model\Table\InboxItems;
use App\Form\App;

/**
 * Follow-up of a request of the inbox, on the module's page of the request:
 * status, who deals with it, deadline, reference in another system, answer to
 * the person and internal notes.
 */
class Update extends App {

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
                'name' => 'status',
                'label' => 'Estado',
                'description' => 'Quem pediu recebe um email quando o estado muda.',
                'required' => true,
                'options' => InboxItems::LABELS,
            ],
            [
                'type' => 'select',
                'name' => 'assignee_id',
                'label' => 'Responsável',
                'options' => ['' => 'Ninguém'] + Inbox::assignees(),
            ],
            [
                'type' => 'date',
                'name' => 'due_on',
                'label' => 'Prazo',
                'prepend' => false,
            ],
            [
                'type' => 'text',
                'name' => 'external_reference',
                'label' => 'Encaminhado para',
                'description' => 'Para o estado «Encaminhado»: a entidade ou o sistema e a referência (por exemplo, BDRE, pedido 2026/123).',
                'maxLength' => 150,
            ],
            [
                'type' => 'textarea',
                'name' => 'response',
                'label' => 'Resposta a quem pediu',
                'description' => 'Enviada por email quando muda.',
                'maxLength' => 4000,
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
