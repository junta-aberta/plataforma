<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Appointments\Form\Appointment;

use App\Form\App;

/**
 * An appointment at the junta's desk: the subject, the time of the chosen
 * day (the day is in the address, so the page works without JavaScript),
 * who comes and how to reach them. Options: `subjects`, `times` ('HH:MM' =>
 * label), `date` (Y-m-d, a read-only field) and `mode`: 'public' (the email
 * required, for the link), 'account' (the account's email, not asked) or
 * 'staff' (at the desk or by phone: the email optional).
 */
class Book extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $mode = (string)($this->config('mode') ?: 'public');
        $subjects = array_map('strval', (array)$this->config('subjects'));
        $elements = [
            [
                'type' => 'radio',
                'name' => 'subject',
                'label' => 'Assunto',
                'options' => array_combine($subjects, $subjects) ?: [],
                'required' => true,
            ],
            [
                'type' => 'radio',
                'name' => 'time',
                'label' => 'Hora',
                'options' => (array)$this->config('times'),
                'required' => true,
            ],
            ['type' => 'hidden', 'name' => 'date', 'value' => (string)$this->config('date'), 'readOnly' => true],
            [
                'type' => 'text',
                'name' => 'name',
                'label' => $mode === 'staff' ? 'Nome' : 'O seu nome',
                'maxLength' => 150,
                'required' => true,
                'attrs' => ['autocomplete' => 'name'],
            ],
        ];
        if ($mode !== 'account') {
            $elements[] = [
                'type' => 'email',
                'name' => 'email',
                'label' => $mode === 'staff' ? 'Email' : 'O seu email',
                'description' => $mode === 'staff' ? 'Para enviar a confirmação e o lembrete na véspera.' : 'Enviamos-lhe um link para confirmar a marcação, que também serve para a cancelar.',
                'maxLength' => 254,
                'required' => $mode !== 'staff',
                'attrs' => ['autocomplete' => 'email', 'inputmode' => 'email', 'spellcheck' => 'false'],
            ];
        }
        $elements[] = [
            'type' => 'text',
            'name' => 'phone',
            'label' => 'Telefone',
            'description' => $mode === 'staff' ? null : 'Se a junta precisar de mudar a hora.',
            'maxLength' => 30,
            'required' => false,
            'attrs' => ['autocomplete' => 'tel', 'inputmode' => 'tel'],
        ];
        $elements[] = [
            'type' => 'textarea',
            'name' => 'notes',
            'label' => $mode === 'staff' ? 'Notas' : 'O que precisa de tratar',
            'description' => $mode === 'staff' ? null : 'Ajuda a junta a preparar o atendimento. Não escreva dados de saúde nem outros dados sensíveis.',
            'maxLength' => 1000,
            'rows' => 3,
            'required' => false,
        ];
        $this->elements()->loadAll(array_map(fn (array $element): array => array_filter($element, fn ($value): bool => $value !== null), $elements));
    }

}
