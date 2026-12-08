<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Form\Market;

use App\Form\App;

/**
 * A fair or market (management area): what it is, where and when, the fee,
 * the vendors' applications and visibility.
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
                'name' => 'name',
                'label' => 'Nome',
                'description' => 'Por exemplo: Feira de Produtores, Mercado de Velharias.',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'summary',
                'label' => 'Resumo',
                'description' => 'Uma frase, mostrada na lista das feiras.',
                'maxLength' => 255,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'description' => 'O que se vende, as regras para os feirantes. Separe os parágrafos com uma linha em branco.',
                'maxLength' => 5000,
                'rows' => 6,
            ],
            [
                'type' => 'text',
                'name' => 'place',
                'label' => 'Local',
                'maxLength' => 255,
            ],
            [
                'type' => 'text',
                'name' => 'schedule',
                'label' => 'Quando',
                'description' => 'Como se diz às pessoas. Por exemplo: último sábado de cada mês, das 8h às 13h. As datas concretas acrescentam-se na página da feira.',
                'maxLength' => 255,
            ],
            [
                'type' => 'text',
                'name' => 'fee',
                'label' => 'Taxa por banca',
                'description' => 'Por exemplo: 5,00 € por dia.',
                'tooltip' => 'Só informação; paga-se na junta.',
                'maxLength' => 150,
            ],
            [
                'type' => 'checkbox',
                'name' => 'applications_open',
                'label' => 'Candidaturas',
                'options' => [1 => 'Os feirantes podem candidatar-se no site'],
            ],
            [
                'type' => 'date',
                'name' => 'applications_until',
                'label' => 'Candidaturas até',
                'description' => 'Opcional.',
                'prepend' => false,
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
