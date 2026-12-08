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

        $this->elements()->loadAll(array_merge([
            $this->fieldFormError(),
            [
                'type' => 'select',
                'name' => 'accessibility_status',
                'label' => 'Estado de conformidade do site',
                'tooltip' => 'Com o Decreto-Lei n.º 83/2018 (WCAG 2.1, nível AA). Sem uma avaliação completa, é «parcialmente conforme».',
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
                'name' => 'accessibility_issues',
                'label' => 'Conteúdo não acessível',
                'description' => 'O que se sabe que não cumpre e porquê (por exemplo, documentos digitalizados antigos). Vazio: nada a declarar.',
                'rows' => 5,
            ],
            [
                'type' => 'select',
                'name' => 'accessibility_seal',
                'label' => 'Selo de usabilidade e acessibilidade',
                'options' => ['' => 'Sem selo'] + LegalInformation::SEALS,
                'required' => false,
            ],
            [
                'type' => 'textarea',
                'name' => 'accessibility_evidence',
                'label' => 'Outras evidências',
                'description' => 'Opcional. Outros esforços para tornar o site acessível (por exemplo, testes com leitores de ecrã).',
                'rows' => 4,
            ],
            [
                'type' => 'text',
                'name' => 'privacy_dpo_name',
                'label' => 'Encarregado de proteção de dados',
                'description' => 'Nome ou entidade.',
                'tooltip' => 'As entidades públicas têm de o designar (artigo 37.º do RGPD).',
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
                'description' => 'Opcional. O que a junta trata e a plataforma não sabe (por exemplo, a videovigilância do edifício). Separe os parágrafos com uma linha em branco.',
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
        ], $this->_evaluationFields()));
    }

/**
 * Fields of the evaluations of the accessibility statement, one group per kind
 * of LegalInformation::EVALUATIONS: `<kind>_date`, `<kind>_report_url`,
 * `<kind>_report_title` and its own fields.
 *
 * @return array<int, array> Element configs.
 */
    protected function _evaluationFields(): array {
        $labels = [
            'tool' => ['text', 'Ferramenta utilizada', 'Por exemplo, AccessMonitor.'],
            'pages' => ['text', 'Amostra (número de páginas)', null],
            'summary' => ['textarea', 'Principais resultados', 'Uma ou duas frases.'],
            'participants' => ['text', 'Participantes', 'Por exemplo, 6 pessoas, 2 delas utilizadoras de tecnologias de apoio.'],
            'tasks' => ['text', 'Tarefas avaliadas', 'Sem dois pontos (:), que o Observatório usa para separar os campos.'],
        ];
        $fields = [];
        foreach (LegalInformation::EVALUATIONS as $kind => $definition) {
            $fields[] = ['type' => 'date', 'name' => $kind . '_date', 'label' => 'Data', 'prepend' => false];
            $fields[] = [
                'type' => 'text',
                'name' => $kind . '_report_url',
                'label' => 'Ligação para o relatório',
                'description' => 'Uma página ou documento do site (começado por /) ou um endereço começado por https://.',
                'maxLength' => 500,
                'attrs' => ['inputmode' => 'url', 'spellcheck' => 'false'],
            ];
            $fields[] = ['type' => 'text', 'name' => $kind . '_report_title', 'label' => 'Título do relatório', 'description' => 'Vazio: «' . $definition['report'] . '».', 'maxLength' => 200];
            foreach (array_keys($definition['fields']) as $field) {
                [$type, $label, $description] = $labels[$field];
                $fields[] = array_filter(['type' => $type, 'name' => $kind . '_' . $field, 'label' => $label, 'description' => $description, 'maxLength' => $type === 'text' ? 200 : 500, 'rows' => $type === 'textarea' ? 2 : null], fn ($value) => $value !== null);
            }
        }

        return $fields;
    }

}
