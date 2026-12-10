<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Meetings\Form\MeetingSubscription;

use App\Form\App;
use Meetings\Model\Table\Meetings;

/**
 * Subscription to the email notices of the meetings (/reunioes): the email
 * and the orgaos followed. With the option `manage`, only the orgaos (the
 * page of the link of the emails).
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $elements = [];
        if (!$this->config('manage')) {
            $elements[] = [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
                'maxLength' => 254,
                'required' => true,
                'attrs' => ['autocomplete' => 'email', 'spellcheck' => 'false'],
            ];
        }
        $elements[] = [
            'type' => 'checkbox',
            'name' => 'orgaos',
            'label' => 'Quero saber das reuniões',
            'options' => array_map(fn (string $name) => 'Da ' . $name, Meetings::ORGAOS),
            'required' => true,
        ];

        $this->elements()->loadAll($elements);
    }

}
