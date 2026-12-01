<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Form\NewsItem;

use App\Form\App;

/**
 * Create and edit a news item (management area).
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
                'type' => 'textarea',
                'name' => 'summary',
                'label' => 'Resumo',
                'description' => 'Uma ou duas frases, mostradas na lista de notícias e na página inicial.',
                'maxLength' => 500,
                'rows' => 3,
            ],
            [
                'type' => 'textarea',
                'name' => 'body',
                'label' => 'Texto',
                'description' => 'Separe os parágrafos com uma linha em branco.',
                'rows' => 12,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'published_at',
                'label' => 'Data de publicação',
                'description' => 'Vazia: a notícia fica em rascunho. Uma data futura agenda a publicação.',
                'timezone' => 'Europe/Lisbon',
                'format' => 'Y-m-d\TH:i',
                'prepend' => false,
            ],
        ]);
    }

}
