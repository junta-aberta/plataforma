<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Documents\Form\Document;

use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use Domain\Documents\Model\Table\Documents;
use Nata\Core\Configure;

/**
 * Create and edit a document (management area). A plain multipart POST; the
 * file is an upload field (App\Form\Traits\UploadFieldTrait).
 *
 * The publication date is typed in Lisbon time and stored in UTC; empty means a
 * draft, a future date schedules the publication.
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
        $this->ajax(false);
        $this->allowFiles(true);

        $this->elements()->loadAll([
            $this->fieldFormError(),
            [
                'type' => 'text',
                'name' => 'title',
                'label' => 'Título',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'category',
                'label' => 'Categoria',
                'required' => true,
                'options' => ['' => 'Escolha…'] + (array)Configure::read('Documents.categories'),
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'description' => 'Opcional. Uma ou duas frases sobre o documento.',
                'maxLength' => 1000,
                'rows' => 3,
            ],
            $this->uploadField('file', 'Ficheiro', Documents::FILE_TYPES, (int)Configure::read('Documents.maxFileBytes'), 1, ['required' => true]),
            [
                'type' => 'datetimelocal',
                'name' => 'published_at',
                'label' => 'Data de publicação',
                'tooltip' => 'Vazia: o documento fica em rascunho. Uma data futura agenda a publicação.',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
        ]);
    }

}
