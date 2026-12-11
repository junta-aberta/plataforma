<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Appointments\Form\AppointmentSettings;

use App\Form\App;

/**
 * The settings of the appointments (management area): the subjects, the
 * length of an appointment, the desks, the notice, how many days ahead and a
 * note shown to whoever books.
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
            [
                'type' => 'textarea',
                'name' => 'subjects',
                'label' => 'Assuntos',
                'description' => 'Um por linha. Ex.: Atestados, Recenseamento eleitoral.',
                'maxLength' => 2000,
                'rows' => 6,
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'minutes',
                'label' => 'Duração de cada atendimento',
                'options' => ['10' => '10 minutos', '15' => '15 minutos', '20' => '20 minutos', '30' => '30 minutos', '45' => '45 minutos', '60' => '1 hora'],
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'desks',
                'label' => 'Atendimentos à mesma hora',
                'tooltip' => 'Quantas pessoas a junta atende ao mesmo tempo (os balcões ou os funcionários no atendimento).',
                'options' => array_combine(array_map('strval', range(1, 6)), array_map('strval', range(1, 6))),
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'notice_hours',
                'label' => 'Antecedência mínima',
                'options' => ['0' => 'Nenhuma', '1' => '1 hora', '2' => '2 horas', '4' => '4 horas', '24' => '1 dia', '48' => '2 dias'],
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'days_ahead',
                'label' => 'Marcações até',
                'options' => ['7' => '1 semana', '14' => '2 semanas', '30' => '1 mês', '60' => '2 meses'],
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'info',
                'label' => 'Informação para quem marca',
                'description' => 'Ex.: traga o cartão de cidadão.',
                'maxLength' => 1000,
                'rows' => 3,
                'required' => false,
            ],
        ]);
    }

}
