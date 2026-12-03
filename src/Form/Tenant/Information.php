<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Tenant;

use App\Core\Tenancy\LegalInformation;
use App\Form\App;

/**
 * "Informação legal" of the tenant (management, junta admin): what the
 * platform needs to write the accessibility statement and the privacy policy,
 * and the link to the complaints book.
 */
class Information extends App {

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
                'type' => 'select',
                'name' => 'accessibility_status',
                'label' => 'Estado de conformidade do site',
                'description' => 'Com o Decreto-Lei n.º 83/2018 (WCAG 2.1, nível AA). Sem uma avaliação completa, é «parcialmente conforme».',
                'options' => LegalInformation::ACCESSIBILITY_STATUSES,
                'required' => true,
            ],
            [
                'type' => 'date',
                'name' => 'accessibility_evaluated_on',
                'label' => 'Data da última avaliação',
                'description' => 'A data em que a declaração foi revista. Vazia: a data em que estes dados foram guardados.',
                'prepend' => false,
            ],
            [
                'type' => 'textarea',
                'name' => 'accessibility_method',
                'label' => 'Como foi avaliado',
                'description' => 'As avaliações automáticas, manuais e os testes com pessoas com deficiência, com as datas e os resultados. Separe os parágrafos com uma linha em branco.',
                'rows' => 5,
            ],
            [
                'type' => 'textarea',
                'name' => 'accessibility_issues',
                'label' => 'Conteúdo não acessível',
                'description' => 'O que se sabe que não cumpre e porquê (por exemplo, documentos digitalizados antigos). Vazio: nada a declarar.',
                'rows' => 5,
            ],
            [
                'type' => 'text',
                'name' => 'privacy_dpo_name',
                'label' => 'Encarregado de proteção de dados',
                'description' => 'Nome ou entidade. As entidades públicas têm de o designar (artigo 37.º do RGPD).',
                'maxLength' => 150,
            ],
            [
                'type' => 'email',
                'name' => 'privacy_dpo_email',
                'label' => 'Email do encarregado de proteção de dados',
                'maxLength' => 254,
                'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'textarea',
                'name' => 'privacy_notes',
                'label' => 'Texto a acrescentar à política de privacidade',
                'description' => 'Opcional: o que a junta trata e a plataforma não sabe (por exemplo, a videovigilância do edifício). Separe os parágrafos com uma linha em branco.',
                'rows' => 5,
            ],
            [
                'type' => 'text',
                'name' => 'complaints_book_url',
                'label' => 'Livro de reclamações',
                'description' => 'O endereço da página da junta no Livro de Reclamações eletrónico, começado por https://. Vazio: não aparece no site.',
                'maxLength' => 500,
                'attrs' => ['inputmode' => 'url', 'spellcheck' => 'false'],
            ],
        ]);
    }

}
