<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Personalities\Form\Personality;

use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use Personalities\Model\Table\Personalities;

/**
 * Add and edit a personality (management area): the name, the kind, the
 * years, who they were, the photo (one, App\Core\Files\Photos) with its
 * origin, the biography (which gives them a page of their own), the consent
 * of a living person, the order and the publication.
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
        $kinds = array_map(fn (array $definition) => $definition['label'], Personalities::KINDS);

        $this->elements()->loadAll([
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'description' => 'O nome por que é conhecida: «Padre Manuel da Fonte», «Maria do Carmo Lopes».',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'kind',
                'label' => 'Área',
                'required' => true,
                'options' => $kinds,
            ],
            [
                'type' => 'text',
                'name' => 'born_year',
                'label' => 'Ano de nascimento',
                'description' => 'Por exemplo: 1890.',
                'attrs' => ['inputmode' => 'numeric', 'pattern' => '[0-9]*'],
            ],
            [
                'type' => 'text',
                'name' => 'died_year',
                'label' => 'Ano da morte',
                'description' => 'Vazio para uma pessoa viva.',
                'attrs' => ['inputmode' => 'numeric', 'pattern' => '[0-9]*'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'living_consent',
                'label' => 'Pessoa viva',
                'options' => [1 => 'A pessoa deu o seu consentimento para aparecer no site'],
                'tooltip' => 'Uma pessoa viva só aparece no site com o consentimento dela (RGPD). Guarde o consentimento por escrito; ela pode retirá-lo a qualquer momento, e então desmarque esta opção.',
            ],
            [
                'type' => 'textarea',
                'name' => 'summary',
                'label' => 'Quem foi',
                'description' => 'Uma frase: «Poeta e professor primário, autor de «Cantigas do Vale».»',
                'tooltip' => 'Aparece no cartão, na pesquisa e quando alguém partilha a página.',
                'maxLength' => 300,
                'rows' => 2,
                'widget' => 'textarea_counter',
            ],
            $this->photosField(Personalities::MAX_PHOTOS, 'Fotografia'),
            [
                'type' => 'text',
                'name' => 'photo_credit',
                'label' => 'Origem da fotografia',
                'description' => 'Quem a tirou ou de onde vem, e a licença: «Arquivo da família, cedida à junta».',
                'tooltip' => 'Não use fotografias copiadas de outros sites sem autorização. Aparece por baixo da fotografia.',
                'maxLength' => 255,
            ],
            [
                'type' => 'textarea',
                'name' => 'biography',
                'label' => 'Biografia',
                'description' => 'A vida, a obra, a ligação à freguesia. Separe os parágrafos com uma linha em branco.',
                'tooltip' => 'Com a biografia, a pessoa ganha uma página própria, ligada do cartão. Sem ela, o cartão tem tudo.',
                'maxLength' => 12000,
                'rows' => 8,
            ],
            [
                'type' => 'text',
                'name' => 'position',
                'label' => 'Ordem',
                'description' => 'Número: os mais baixos aparecem primeiro.',
                'attrs' => ['inputmode' => 'numeric', 'pattern' => '[0-9]*'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'published',
                'label' => 'Publicação',
                'options' => [1 => 'Visível no site'],
            ],
        ]);
    }

}
