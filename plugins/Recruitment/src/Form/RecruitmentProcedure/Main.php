<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Recruitment\Form\RecruitmentProcedure;

use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use Nata\Core\Configure;
use Recruitment\Model\Table\RecruitmentFiles;
use Recruitment\Model\Table\RecruitmentProcedures;

/**
 * Create and edit a procedimento concursal (management area): the post, the
 * notice, the dates of the applications, the stage and, on each save, one
 * new document with its kind, title and day of publication.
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

        $this->elements()->loadAll([
            [
                'type' => 'text',
                'name' => 'title',
                'label' => 'Posto de trabalho',
                'description' => 'Como no aviso. Por exemplo: Assistente operacional (cantoneiro de limpeza).',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'positions',
                'label' => 'Número de postos',
                'required' => true,
                'attrs' => ['inputmode' => 'numeric', 'pattern' => '[0-9]*'],
            ],
            [
                'type' => 'select',
                'name' => 'employment',
                'label' => 'Vínculo',
                'required' => true,
                'options' => RecruitmentProcedures::EMPLOYMENT,
            ],
            [
                'type' => 'text',
                'name' => 'reference',
                'label' => 'Publicação do aviso',
                'description' => 'Por exemplo: Aviso n.º 1234/2026, Diário da República, 2.ª série.',
                'maxLength' => 255,
                'required' => false,
            ],
            [
                'type' => 'text',
                'name' => 'bep_code',
                'label' => 'Código da oferta na BEP',
                'tooltip' => 'O código da oferta na Bolsa de Emprego Público, onde o aviso é publicado na íntegra.',
                'description' => 'Por exemplo: OE202612/0123.',
                'maxLength' => 40,
                'required' => false,
            ],
            ['type' => 'date', 'name' => 'applications_from', 'label' => 'Candidaturas a partir de', 'required' => true, 'prepend' => false],
            ['type' => 'date', 'name' => 'applications_until', 'label' => 'Candidaturas até', 'required' => true, 'prepend' => false],
            [
                'type' => 'textarea',
                'name' => 'summary',
                'label' => 'Resumo',
                'description' => 'As funções, os requisitos e como se candidatar. O aviso tem a informação completa.',
                'maxLength' => 5000,
                'rows' => 6,
                'required' => false,
            ],
            [
                'type' => 'select',
                'name' => 'stage',
                'label' => 'Estado',
                'required' => true,
                'tooltip' => 'Em curso, o site mostra se as candidaturas estão abertas pelas datas. Concluído, depois da lista unitária de ordenação final homologada; cancelado, se o procedimento cessou.',
                'options' => RecruitmentProcedures::STAGES,
            ],
            [
                'type' => 'text',
                'name' => 'stage_note',
                'label' => 'Nota sobre o estado',
                'description' => 'Por exemplo: procedimento cessado por falta de candidatos.',
                'maxLength' => 255,
                'required' => false,
            ],
            [
                'type' => 'checkbox',
                'name' => 'published',
                'label' => 'Publicação',
                'options' => [1 => 'Visível no site'],
            ],
            [
                'type' => 'select',
                'name' => 'document_kind',
                'label' => 'Tipo de documento',
                'options' => RecruitmentFiles::KINDS,
                'required' => false,
            ],
            [
                'type' => 'text',
                'name' => 'document_title',
                'label' => 'Título do documento',
                'description' => 'Sem título, fica o tipo. Por exemplo: Ata n.º 2 do júri.',
                'maxLength' => 255,
                'required' => false,
            ],
            ['type' => 'date', 'name' => 'document_on', 'label' => 'Publicado a', 'required' => false, 'prepend' => false],
            $this->uploadField('document', 'Documento', RecruitmentFiles::FILE_TYPES, (int)Configure::read('Recruitment.maxFileBytes'), 1, ['choose' => 'Escolher o documento']),
        ]);
    }

}
