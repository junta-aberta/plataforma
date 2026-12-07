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
 * status, who deals with it, deadline and where it was forwarded. The
 * messages to the person and the internal notes are Inbox/Message and
 * Inbox/Note.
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
                'description' => 'O freguês recebe um email com o novo estado.',
                'required' => true,
                'options' => InboxItems::LABELS,
            ],
            [
                'type' => 'select',
                'name' => 'assignee_id',
                'label' => 'Responsável',
                'placeholder' => 'Ninguém',
                'options' => Inbox::assignees(),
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
                'description' => 'A entidade ou o sistema e a referência (por exemplo, BDRE, pedido 2026/123).',
                'maxLength' => 150,
            ],
        ]);
    }

}
