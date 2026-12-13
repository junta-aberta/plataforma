<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Associations\Form\Association;

use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use Associations\Model\Table\Associations;

/**
 * Add and edit an association or institution (management area): the name,
 * the kind, what it does, the logo (one photo, App\Core\Files\Photos), the
 * contacts, the seat with its point (filled by the map's pin or typed), a
 * longer text (which gives it its own page), the order and the publication.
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
        $kinds = array_map(fn (array $definition) => $definition['label'], Associations::KINDS);

        $this->elements()->loadAll([
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'description' => 'O nome por extenso, com a sigla no fim se a usarem: «Associação Desportiva do Vale (ADV)».',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'kind',
                'label' => 'Tipo',
                'required' => true,
                'options' => $kinds,
            ],
            [
                'type' => 'textarea',
                'name' => 'summary',
                'label' => 'O que faz',
                'description' => 'Uma frase: por exemplo, «Futebol de formação para crianças dos 6 aos 14 anos e equipa de veteranos.»',
                'tooltip' => 'Aparece no cartão da associação, na pesquisa e quando alguém partilha a página.',
                'maxLength' => 300,
                'rows' => 2,
                'widget' => 'textarea_counter',
            ],
            $this->photosField(Associations::MAX_LOGOS, 'Logótipo'),
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'maxLength' => 30,
                'attrs' => ['inputmode' => 'tel'],
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
            ],
            [
                'type' => 'text',
                'name' => 'website',
                'label' => 'Site ou página nas redes',
                'description' => 'Endereço completo, começado por https://',
                'maxLength' => 255,
                'attrs' => ['inputmode' => 'url', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Sede',
                'description' => 'A morada ou uma indicação: «Rua da Escola, no antigo edifício da escola primária».',
                'maxLength' => 200,
            ],
            [
                'type' => 'text',
                'name' => 'latitude',
                'label' => 'Latitude',
                'description' => 'Fica escrita ao marcar a sede no mapa.',
                'tooltip' => 'Também pode colar as coordenadas copiadas do Google Maps («41.442103, -8.296114»): ficam as duas nos campos certos. Sem coordenadas, a associação não aparece no mapa nem tem o botão «Direções».',
                'maxLength' => 40,
                'attrs' => ['inputmode' => 'decimal', 'spellcheck' => 'false', 'autocomplete' => 'off'],
            ],
            [
                'type' => 'text',
                'name' => 'longitude',
                'label' => 'Longitude',
                'maxLength' => 20,
                'attrs' => ['inputmode' => 'decimal', 'spellcheck' => 'false', 'autocomplete' => 'off'],
            ],
            ['type' => 'hidden', 'name' => 'location_accuracy'],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Mais sobre a associação',
                'description' => 'A história, as atividades, os horários dos treinos ou dos ensaios. Separe os parágrafos com uma linha em branco.',
                'tooltip' => 'Com este texto, a associação ganha uma página própria, ligada do cartão. Sem ele, o cartão tem tudo.',
                'maxLength' => 8000,
                'rows' => 6,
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
