<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Orgaos\Form\OrgaoMember;

use App\Form\App;
use Domain\Orgaos\Model\Table\OrgaoMembers;

/**
 * A member of an orgao in a term (management area). A plain multipart POST:
 * the photo is a file input in the template.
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
                'type' => 'select',
                'name' => 'orgao',
                'label' => 'Órgão',
                'required' => true,
                'options' => OrgaoMembers::ORGAOS,
            ],
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'role',
                'label' => 'Cargo',
                'description' => 'Por exemplo: Presidente, Secretário, Tesoureiro, Vogal, Presidente da Mesa.',
                'maxLength' => 100,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'party',
                'label' => 'Lista ou partido',
                'description' => 'Opcional.',
                'maxLength' => 100,
            ],
            [
                'type' => 'text',
                'name' => 'responsibilities',
                'label' => 'Pelouros',
                'description' => 'Opcional. As áreas de que trata, separadas por vírgulas.',
                'maxLength' => 500,
            ],
            [
                'type' => 'text',
                'name' => 'position',
                'label' => 'Ordem',
                'description' => 'Número: os mais baixos aparecem primeiro.',
                'attrs' => ['inputmode' => 'numeric', 'pattern' => '[0-9]*', 'maxlength' => '4'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'remove_photo',
                'label' => 'Fotografia atual',
                'options' => [1 => 'Retirar a fotografia'],
            ],
        ]);
    }

}
