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
                'description' => 'Só com identificação.',
                'maxLength' => 150,
                'required' => false,
                'attrs' => ['autocomplete' => $staff ? 'off' : 'name'],
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
                'description' => $staff ? 'Só com identificação.' : 'Só com identificação. Avisamos quando houver novidades, sem escrever o conteúdo da denúncia.',
                'maxLength' => 254,
                'required' => false,
                'attrs' => ['autocomplete' => $staff ? 'off' : 'email', 'inputmode' => 'email', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'description' => 'Só com identificação.',
                'maxLength' => 30,
                'required' => false,
                'attrs' => ['autocomplete' => $staff ? 'off' : 'tel', 'inputmode' => 'tel'],
            ],
        ]);
        $this->elements()->loadAll($elements);
    }

}
