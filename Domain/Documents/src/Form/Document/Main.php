<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Documents\Form\Document;

use App\Form\App;
use Nata\Core\Configure;

/**
 * Create and edit a document (management area). A plain multipart POST: the
 * file input is in the template (App\Core\Files\Uploads).
 *
 * The publication date is typed in Lisbon time and stored in UTC; empty means a
 * draft, a future date schedules the publication.
 */
class Main extends App {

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
                'placeholder' => 'Escolha…',
                'options' => (array)Configure::read('Documents.categories'),
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'description' => 'Opcional. Uma ou duas frases sobre o documento.',
                'maxLength' => 1000,
                'rows' => 3,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'published_at',
                'label' => 'Data de publicação',
                'description' => 'Vazia: o documento fica em rascunho. Uma data futura agenda a publicação.',
                'timezone' => 'Europe/Lisbon',
                'format' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
        ]);
    }

}
