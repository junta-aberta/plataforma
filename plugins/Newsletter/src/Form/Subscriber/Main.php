<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Newsletter\Form\Subscriber;

use App\Form\App;

/**
 * Subscription to the alerts and to the newsletter (/subscrever): the email
 * and a switch for each list. With the option `manage`, only the switches
 * (the page of the link of the emails).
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
            'name' => 'alerts',
            'label' => '',
            'description' => 'Logo que acontecem: avisos urgentes, cortes de luz e água, avisos meteorológicos laranja e vermelho, e os dias em que a junta fecha ou muda o horário.',
            'options' => [1 => 'Alertas'],
            'multiple' => false,
            'required' => false,
            'layout' => 'switch',
        ];
        $elements[] = [
            'type' => 'checkbox',
            'name' => 'newsletter',
            'label' => '',
            'description' => 'Uma vez por semana, à sexta-feira: o que vem aí nos próximos dias e o que se passou na freguesia.',
            'options' => [1 => 'Newsletter semanal'],
            'multiple' => false,
            'required' => false,
            'layout' => 'switch',
        ];

        $this->elements()->loadAll($elements);
    }

}
