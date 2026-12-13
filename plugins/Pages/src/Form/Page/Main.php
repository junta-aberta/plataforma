<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pages\Form\Page;

use App\Core\Files\Photos;
use App\Form\App;
use App\Form\Traits\ImageFieldsTrait;
use Pages\Model\Entity\Page;

/**
 * Create and edit an institutional page (management area), with its photos
 * (App\Core\Files\Photos; ManagesPhotos in the controller).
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
        // Without JavaScript the photos go as a multipart POST.
        $this->allowFiles(true);

        $this->elements()->loadAll(array_merge([
            [
                'type' => 'text',
                'name' => 'title',
                'label' => 'Título',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'body',
                'label' => 'Texto',
                'description' => 'Separe os parágrafos com uma linha em branco.',
                'rows' => 14,
            ],
            [
                'type' => 'select',
                'name' => 'menu_section',
                'label' => 'Página de uma secção do menu',
                'options' => ['' => 'Não'] + array_map(fn (string $label): string => 'Sim: «' . $label . '»', Page::MENU_SECTIONS),
                'required' => false,
                'label.optional' => false,
                'tooltip' => 'A página aparece em primeiro lugar no submenu, com este nome, e lista as outras páginas da secção. Cada secção tem uma só: escolher esta tira a marca da outra.',
            ],
            [
                'type' => 'checkbox',
                'name' => 'published',
                'label' => 'Publicação',
                'options' => [1 => 'Publicada (visível no site)'],
                'multiple' => false,
                'required' => false,
            ],
        ], $this->fieldsPhotos(Photos::MAX)));
    }

}
