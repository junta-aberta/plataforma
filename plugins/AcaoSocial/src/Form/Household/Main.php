<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace AcaoSocial\Form\Household;

use AcaoSocial\Model\Table\AcaoSocialHouseholds;
use App\Form\App;

/**
 * A process of the acao social: who asked, the household, the situation,
 * the dates and the state.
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
            ['type' => 'text', 'name' => 'holder_name', 'label' => 'Nome de quem pede o apoio', 'maxLength' => 150, 'required' => true, 'attrs' => ['autocomplete' => 'off']],
            ['type' => 'text', 'name' => 'nif', 'label' => 'NIF', 'maxLength' => 9, 'required' => false, 'attrs' => ['autocomplete' => 'off', 'inputmode' => 'numeric']],
            ['type' => 'text', 'name' => 'address', 'label' => 'Morada', 'maxLength' => 255, 'required' => false, 'attrs' => ['autocomplete' => 'off']],
            ['type' => 'text', 'name' => 'phone', 'label' => 'Telefone', 'maxLength' => 30, 'required' => false, 'attrs' => ['autocomplete' => 'off', 'inputmode' => 'tel']],
            ['type' => 'email', 'name' => 'email', 'label' => 'Email', 'maxLength' => 254, 'required' => false, 'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false']],
            [
                'type' => 'textarea',
                'name' => 'members_text',
                'label' => 'Outros membros do agregado',
                'description' => 'Um por linha: nome; parentesco; ano de nascimento. Ex.: Rui Exemplo; filho; 2015',
                'maxLength' => 3000,
                'rows' => 5,
                'required' => false,
            ],
            ['type' => 'text', 'name' => 'monthly_income', 'label' => 'Rendimento mensal do agregado (€)', 'maxLength' => 12, 'required' => false, 'attrs' => ['inputmode' => 'decimal']],
            ['type' => 'text', 'name' => 'referred_by', 'label' => 'Encaminhado por', 'description' => 'Ex.: escola, centro de saúde, Segurança Social.', 'maxLength' => 150, 'required' => false],
            [
                'type' => 'textarea',
                'name' => 'situation',
                'label' => 'Situação e plano',
                'tooltip' => 'O que foi avaliado e o que se combinou. Escreva só o necessário para o apoio: estes dados são sensíveis.',
                'maxLength' => 10000,
                'rows' => 6,
                'required' => false,
            ],
            ['type' => 'date', 'name' => 'opened_on', 'label' => 'Aberto a', 'required' => true, 'prepend' => false],
            ['type' => 'date', 'name' => 'review_on', 'label' => 'Rever a situação a', 'required' => false, 'prepend' => false],
            [
                'type' => 'date',
                'name' => 'informed_on',
                'label' => 'Informado sobre os dados a',
                'tooltip' => 'O dia em que a pessoa recebeu a informação sobre o tratamento dos seus dados (a política de privacidade da freguesia).',
                'required' => false,
                'prepend' => false,
            ],
            ['type' => 'select', 'name' => 'status', 'label' => 'Estado', 'options' => AcaoSocialHouseholds::STATUSES, 'required' => true],
            ['type' => 'text', 'name' => 'closed_reason', 'label' => 'Motivo do encerramento', 'maxLength' => 255, 'required' => false],
        ]);
    }

}
