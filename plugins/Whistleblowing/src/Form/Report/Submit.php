<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Form\Report;

use App\Form\App;
use Whistleblowing\Service\Reports;

/**
 * A report to the junta's internal reporting channel: what it is about, what
 * happened, who is involved and, unless anonymous, who reports. With the
 * option `mode` 'staff' (a report made by phone or in a meeting, recorded by
 * the junta), also how and when it was made.
 */
class Submit extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $staff = $this->config('mode') === 'staff';
        // Who reports: asked only when the report is not anonymous. With
        // JavaScript the fields show only then (data-shown-when, as the
        // questions of one case of the services); without it they stay, and
        // the legend of the public page (or, in the management, the
        // description of each field) says when to fill them in.
        $identified = ['data-shown-when' => 'anonymous', 'data-shown-value' => '0'];
        $staffNote = $staff ? ['description' => 'Só com identificação.'] : [];
        $elements = [];
        if ($staff) {
            $channels = Reports::CHANNELS;
            unset($channels['online']);
            $elements[] = ['type' => 'select', 'name' => 'channel', 'label' => 'Como foi feita', 'options' => $channels, 'required' => true];
            $elements[] = ['type' => 'date', 'name' => 'received_on', 'label' => 'Dia em que foi feita', 'required' => true, 'prepend' => false];
        }
        $elements = array_merge($elements, [
            [
                'type' => 'select',
                'name' => 'category',
                'label' => 'Assunto',
                'options' => ['' => 'Escolha…'] + Reports::CATEGORIES,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => $staff ? 'O que foi denunciado' : 'O que aconteceu',
                'description' => $staff ? 'A transcrição ou a ata da comunicação, aprovada por quem denunciou.' : 'Quando e onde, o que viu ou sabe e como teve conhecimento. Não junte dados pessoais que não sejam precisos.',
                'maxLength' => 20000,
                'rows' => 10,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'involved',
                'label' => 'Quem está envolvido',
                'maxLength' => 2000,
                'rows' => 3,
                'required' => false,
            ],
            [
                'type' => 'radio',
                'name' => 'anonymous',
                'label' => 'Identificação',
                'label.optional' => false,
                'options' => ['1' => 'Sem identificação (denúncia anónima)', '0' => $staff ? 'Com a identificação de quem denunciou' : 'Com a minha identificação (confidencial)'],
                'required' => true,
                'value' => '1',
            ],
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'maxLength' => 150,
                'required' => false,
                'attrs' => ['autocomplete' => $staff ? 'off' : 'name'] + $identified,
            ] + $staffNote,
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
                'description' => $staff ? 'Só com identificação.' : 'Avisamos quando houver novidades, sem escrever o conteúdo da denúncia.',
                'maxLength' => 254,
                'required' => false,
                'attrs' => ['autocomplete' => $staff ? 'off' : 'email', 'inputmode' => 'email', 'spellcheck' => 'false'] + $identified,
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'maxLength' => 30,
                'required' => false,
                'attrs' => ['autocomplete' => $staff ? 'off' : 'tel', 'inputmode' => 'tel'] + $identified,
            ] + $staffNote,
        ]);
        $this->elements()->loadAll($elements);
    }

}
