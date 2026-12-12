<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Tenant;

use App\Core\Calendar\Holidays;
use App\Core\Files\Uploads;
use App\Core\Tenancy\SocialLinks;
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
        $this->allowFiles(true);

        $social = [];
        foreach (SocialLinks::NETWORKS as $network => $info) {
            $social[] = [
                'type' => 'text',
                'name' => 'social_' . $network,
                'label' => $info['label'],
                'description' => 'Por exemplo: ' . $info['example'],
                'attrs' => ['inputmode' => 'url', 'autocomplete' => 'off', 'spellcheck' => 'false'],
            ];
        }

        $this->elements()->loadAll(array_merge($social, [
            $this->uploadField('coat_of_arms', 'Brasão', Uploads::IMAGES, 2 * 1024 * 1024, 1, [
                'choose' => 'Escolher brasão',
                'icon' => 'image',
                'hint' => 'PNG, JPG ou WebP, até 2 MB, de preferência com fundo transparente.',
            ]),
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
                'type' => 'select',
                'name' => 'municipal_holiday_rule',
                'label' => 'Feriado municipal',
                'tooltip' => 'Conta para os prazos em dias úteis da caixa de pedidos quando a instalação não usa o Calendas.',
                'options' => ['' => 'Não definido', 'fixed' => 'Numa data fixa'] +Holidays::MOVABLE_MUNICIPAL,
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
                'description' => 'Cabeçalho do site e botões.',
                'tooltip' => 'Se o contraste não chegar ao nível AA, o site usa um tom próximo que chega.',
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
        ], $this->fieldsImage(), [
            [
                'type' => 'text',
                'name' => 'cover_caption',
                'label' => 'Legenda da fotografia',
                'description' => 'Aparece sobre a fotografia, no canto. Ex.: Largo do antigo convento.',
                'tooltip' => 'A descrição acima é lida pelos leitores de ecrã e não aparece. A legenda é para toda a gente; sem ela, a fotografia fica sem texto por cima.',
                'required' => false,
            ],
        ]));
    }

}
