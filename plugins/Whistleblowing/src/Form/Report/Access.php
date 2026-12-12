<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Form\Report;

use App\Form\App;

/**
 * Opening a report to follow it: the reference and the key given when it was
 * made.
 */
class Access extends App {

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
                'name' => 'reference',
                'label' => 'Referência',
                'description' => 'Ex.: K7MP2QXA',
                'maxLength' => 20,
                'required' => true,
                'attrs' => ['autocomplete' => 'off', 'autocapitalize' => 'characters', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'password',
                'name' => 'key',
                'label' => 'Chave',
                'description' => 'Ex.: ABCD-EFGH-JKLM-NPQR',
                'maxLength' => 40,
                'required' => true,
                'attrs' => ['autocomplete' => 'off', 'autocapitalize' => 'characters', 'spellcheck' => 'false'],
            ],
        ]);
    }

}
