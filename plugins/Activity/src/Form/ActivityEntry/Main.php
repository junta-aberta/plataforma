<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Activity\Form\ActivityEntry;

use Activity\Model\Table\ActivityEntries;
use App\Form\App;
use App\Core\Files\Photos;
use App\Form\Traits\ImageFieldsTrait;

/**
 * Register and edit a piece of work of the junta (management area), with
 * optional photos (App\Core\Files\Photos, checked by the controller with
 * App\Controller\Admin\Traits\ManagesPhotos).
 */
class Main extends App {

    use ImageFieldsTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->allowFiles(true);
        $categories = array_map(fn (array $definition) => $definition['label'], ActivityEntries::CATEGORIES);

        $this->elements()->loadAll(array_merge([
            [
                'type' => 'text',
                'name' => 'title',
                'label' => 'O que foi feito',
                'description' => 'Por exemplo: Repavimentação da Rua do Moinho.',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'category',
                'label' => 'Categoria',
                'required' => true,
                'options' => $categories,
            ],
            [
                'type' => 'date',
                'name' => 'done_on',
                'label' => 'Dia',
                'tooltip' => 'O dia em que o trabalho foi feito ou terminou. Um dia que ainda não chegou só aparece no site nesse dia.',
                'required' => true,
                'prepend' => false,
            ],
            [
                'type' => 'text',
                'name' => 'place',
                'label' => 'Local',
                'description' => 'Por exemplo: Largo da Feira.',
                'maxLength' => 150,
            ],
            [
                'type' => 'textarea',
                'name' => 'body',
                'label' => 'Texto',
                'description' => 'Duas ou três frases: o que foi feito e para quê. Separe os parágrafos com uma linha em branco.',
                'maxLength' => 3000,
                'rows' => 5,
            ],
            [
                'type' => 'checkbox',
                'name' => 'published',
                'label' => 'Publicação',
                'options' => [1 => 'Visível no site'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'facebook_share',
                'label' => '',
                'description' => '',
                'options' => [1 => 'Publicar também no Facebook'],
                'multiple' => false,
                'required' => false,
                'layout' => 'checkbox_described',
            ],
        ], $this->fieldsPhotos(Photos::MAX)));
    }

}
