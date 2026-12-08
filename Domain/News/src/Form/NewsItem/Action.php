<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Form\NewsItem;

use App\Form\App;

/**
 * The actions on a news item that need a POST but no data: move to the trash
 * and restore. The page renders this form once, empty, and each button
 * submits it with its own address (`form="…"` and `formaction`): rendering
 * the same form twice would give the second one no hidden fields. Sent by
 * AJAX to the formaction of the button (NataPHP >= 3.1.4), with the CSRF
 * token; the hidden field is what makes the form "submitted".
 */
class Action extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            [
                'type' => 'hidden',
                'name' => 'confirm',
                'value' => 1,
                'readOnly' => true,
            ],
        ]);
    }

}
