<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Form\Garden;

use App\Form\App;

/**
 * A community garden (management area): where it is, the rules, the watering
 * calendar, the fee, the applications and visibility.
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
                'description' => 'Por exemplo: Hortas Comunitárias da Quinta do Rio.',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Local',
                'maxLength' => 255,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'description' => 'Quantos talhões tem, o que existe (água, arrecadação, compostor). Separe os parágrafos com uma linha em branco.',
                'maxLength' => 5000,
                'rows' => 5,
            ],
            [
                'type' => 'textarea',
                'name' => 'rules',
                'label' => 'Regras de utilização',
                'description' => 'O regulamento em linguagem simples: quem pode ter um talhão, o que se pode cultivar, o que não se pode fazer, quando se perde o talhão.',
                'maxLength' => 10000,
                'rows' => 8,
            ],
            [
                'type' => 'textarea',
                'name' => 'watering',
                'label' => 'Calendário de rega',
                'description' => 'Uma linha por período. Por exemplo: De junho a setembro: talhões ímpares às segundas, quartas e sextas; pares às terças, quintas e sábados.',
                'maxLength' => 2000,
                'rows' => 4,
            ],
            [
                'type' => 'text',
                'name' => 'fee',
                'label' => 'Taxa',
                'description' => 'Por exemplo: 15,00 € por ano.',
                'tooltip' => 'Só informação; paga-se na junta.',
                'maxLength' => 150,
            ],
            [
                'type' => 'checkbox',
                'name' => 'applications_open',
                'label' => 'Candidaturas',
                'options' => [1 => 'Aceitar candidaturas no site (entram na lista de espera)'],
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
