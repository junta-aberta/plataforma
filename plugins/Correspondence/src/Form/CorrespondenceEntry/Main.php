<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Correspondence\Form\CorrespondenceEntry;

use App\Core\Inbox\Inbox;
use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use Correspondence\Model\Table\CorrespondenceEntries;
use Nata\Core\Configure;

/**
 * An entry of the register of the correspondence: the day, how it came or
 * went, who sent it or to whom it went, the subject, the reply it answers,
 * the document and, for an incoming one, who handles it, by when and whether
 * it is handled. Options: `incoming` (bool), `replies` (id => label, the
 * entries it may answer).
 */
class Main extends App {

    use UploadFieldTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->allowFiles(true);

        $incoming = (bool)$this->config('incoming');
        $elements = [
            [
                'type' => 'date',
                'name' => 'entry_on',
                'label' => $incoming ? 'Recebida a' : 'Enviada a',
                'required' => true,
                'prepend' => false,
            ],
            [
                'type' => 'select',
                'name' => 'medium',
                'label' => $incoming ? 'Como chegou' : 'Como foi enviada',
                'options' => CorrespondenceEntries::MEDIUMS,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'party',
                'label' => $incoming ? 'Remetente' : 'Destinatário',
                'description' => $incoming ? 'Ex.: Câmara Municipal, um freguês, uma empresa.' : null,
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'party_reference',
                'label' => $incoming ? 'Referência do remetente' : 'Registo dos CTT',
                'tooltip' => $incoming ? 'O número do ofício ou a referência que vem na carta.' : 'O número do registo, numa carta registada.',
                'maxLength' => 100,
                'required' => false,
            ],
            [
                'type' => 'text',
                'name' => 'subject',
                'label' => 'Assunto',
                'maxLength' => 255,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'summary',
                'label' => 'Resumo',
                'maxLength' => 5000,
                'rows' => 4,
                'required' => false,
            ],
            [
                'type' => 'select',
                'name' => 'reply_to_id',
                'label' => $incoming ? 'Resposta a' : 'Em resposta a',
                'tooltip' => $incoming ? 'Se responde a uma saída da junta.' : 'A entrada a que esta saída responde.',
                'options' => ['' => 'Nenhuma'] + (array)$this->config('replies'),
                'required' => false,
            ],
        ];
        if ($incoming) {
            $elements[] = ['type' => 'select', 'name' => 'assignee_id', 'label' => 'Responsável', 'options' => ['' => 'Ninguém'] + Inbox::assignees(), 'required' => false];
            $elements[] = ['type' => 'date', 'name' => 'due_on', 'label' => 'Prazo', 'required' => false, 'prepend' => false];
            $elements[] = [
                'type' => 'checkbox',
                'name' => 'done',
                'label' => 'Tratamento',
                'tooltip' => 'Sai da lista das que estão por tratar.',
                'options' => [1 => 'Tratada'],
            ];
        }
        $elements[] = $this->uploadField('document', $incoming ? 'Documento digitalizado' : 'Documento enviado', CorrespondenceEntries::FILE_TYPES, (int)Configure::read('Correspondence.maxFileBytes'), 1, ['choose' => 'Escolher o documento', 'hint' => null]);
        $this->elements()->loadAll($elements);
    }

}
