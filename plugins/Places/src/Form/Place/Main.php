<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Places\Form\Place;

use App\Core\Files\Photos;
use App\Form\App;
use App\Form\Traits\ImageFieldsTrait;
use Places\Model\Table\Places;

/**
 * Add and edit a place of interest (management area): the text, the point on
 * the map (filled by the map's pin or typed), how to visit it, what there is
 * on the spot, the contacts and the photos (App\Core\Files\Photos, checked by
 * the controller with App\Controller\Admin\Traits\ManagesPhotos).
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
        $categories = array_map(fn (array $definition) => $definition['label'], Places::CATEGORIES);

        $this->elements()->loadAll(array_merge([
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'description' => 'Por exemplo: Ponte Velha, Capela de Santa Marta.',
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
                'type' => 'textarea',
                'name' => 'summary',
                'label' => 'Resumo',
                'description' => 'Uma ou duas frases: o que é e porque vale a visita.',
                'tooltip' => 'Aparece na lista dos locais, na pesquisa e quando alguém partilha a página nas redes sociais.',
                'maxLength' => 300,
                'rows' => 2,
                'widget' => 'textarea_counter',
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Sobre o local',
                'description' => 'A história, o que ver, curiosidades. Separe os parágrafos com uma linha em branco.',
                'maxLength' => 8000,
                'rows' => 8,
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Morada ou indicação',
                'description' => 'Por exemplo: Rua do Moinho, junto à ponte.',
                'maxLength' => 200,
            ],
            [
                'type' => 'text',
                'name' => 'latitude',
                'label' => 'Latitude',
                'description' => 'Fica escrita ao marcar o local no mapa.',
                'tooltip' => 'Também pode colar as coordenadas copiadas do Google Maps («41.442103, -8.296114»): ficam as duas nos campos certos.',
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
                'name' => 'visiting',
                'label' => 'Visitas e horário',
                'description' => 'Por exemplo: Acesso livre. Ou: Aberta ao domingo, das 9h00 às 12h00; noutros dias, peça a chave na junta.',
                'tooltip' => 'Numa festa ou romaria, escreva quando é: «No último domingo de julho».',
                'maxLength' => 1000,
                'rows' => 3,
            ],
            [
                'type' => 'textarea',
                'name' => 'accessibility',
                'label' => 'Acessibilidade',
                'description' => 'Por exemplo: Entrada sem degraus pela porta lateral; o caminho até ao miradouro é de terra batida.',
                'maxLength' => 1000,
                'rows' => 2,
            ],
            [
                'type' => 'checkbox',
                'name' => 'facilities',
                'label' => 'O que há no local',
                'options' => Places::FACILITIES,
                'multiple' => true,
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'description' => 'Para marcar uma visita ou pedir a chave.',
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
                'label' => 'Site',
                'description' => 'Endereço completo, começado por https://',
                'maxLength' => 255,
                'attrs' => ['inputmode' => 'url', 'spellcheck' => 'false'],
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
        ], $this->fieldsPhotos(Photos::MAX)));
    }

}
