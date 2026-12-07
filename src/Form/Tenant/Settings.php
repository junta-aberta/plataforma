<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Tenant;

use App\Core\Calendar\Holidays;
use App\Core\Theme\SiteThemes;
use App\Form\App;
use App\Form\Traits\ImageFieldsTrait;

/**
 * Identity and contacts of the tenant, edited by its junta admin
 * (/gestao/freguesia). The slug, the domain, the concelho and the distrito
 * belong to the platform. A plain multipart POST: the coat of arms and the
 * cover photo are file inputs in the template. The style of the site is a radio
 * group written by the template (a card for each style, with its preview).
 */
class Settings extends App {

    use ImageFieldsTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->ajax(false);
        $this->allowFiles(true);

        $this->elements()->loadAll(array_merge([
            $this->fieldFormError(),
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'description' => 'Como aparece no site, nos emails e nos atestados. Por exemplo: Freguesia de Vale Exemplo.',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
                'description' => 'Recebe os avisos de ocorrências e de pedidos; as respostas aos emails do site vão para aqui.',
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'maxLength' => 30,
                'attrs' => ['inputmode' => 'tel', 'autocomplete' => 'off'],
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Morada',
                'maxLength' => 255,
            ],
            [
                'type' => 'textarea',
                'name' => 'opening_hours',
                'label' => 'Horário de atendimento',
                'description' => 'Uma linha por período, com os dias e as horas separados por dois pontos. Por exemplo: Segunda a sexta: 9h00–12h30 e 14h00–17h30',
                'maxLength' => 1000,
                'rows' => 4,
            ],
            [
                'type' => 'select',
                'name' => 'municipal_holiday_rule',
                'label' => 'Feriado municipal',
                'description' => 'Conta para os prazos em dias úteis da caixa de pedidos quando a instalação não usa o Calendas.',
                'options' => ['' => 'Não definido', 'fixed' => 'Numa data fixa'] + Holidays::MOVABLE_MUNICIPAL,
            ],
            [
                'type' => 'text',
                'name' => 'municipal_holiday_date',
                'label' => 'Data do feriado municipal',
                'description' => 'Para «Numa data fixa»: dia e mês, por exemplo 24/06.',
                'maxLength' => 5,
                'attrs' => ['inputmode' => 'numeric'],
            ],
            [
                'type' => 'color',
                'name' => 'primary_color',
                'label' => 'Cor principal',
                'description' => 'Cabeçalho do site e botões. Se o contraste não chegar ao nível AA, o site usa um tom próximo que chega.',
                'required' => true,
            ],
            [
                'type' => 'color',
                'name' => 'secondary_color',
                'label' => 'Cor secundária',
                'description' => 'Linha por baixo do menu e pormenores.',
                'required' => true,
            ],
            [
                // The cards of the styles are written by the template (Admin/Settings/index.tpl).
                'type' => 'radio',
                'name' => 'site_theme',
                'label' => '',
                'options' => SiteThemes::options(),
                'required' => false,
            ],
        ], $this->fieldsImage()));
    }

}
