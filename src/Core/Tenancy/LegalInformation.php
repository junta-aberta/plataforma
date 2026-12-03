<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

/**
 * Values of the legal information of a tenant (columns of tenants: the
 * accessibility statement, the privacy policy, the complaints book).
 *
 * The accessibility statement follows the machine-readable model of AMA's
 * generator (Gerador WAI-Tools PT), whose mr-* classes the Observatório
 * Português da Acessibilidade Web reads (amagovpt/monitor-server,
 * accessibility-statement-module): the conformance status, the date and the
 * lists of evaluations, each item "(Y-m-d). Relatório: <a>…</a>" with the
 * fields below as "Name: value". A statement is complete for the Observatório
 * with the status, the date, an automatic and a manual evaluation.
 */
class LegalInformation {

/**
 * Accessibility statuses (conformance with the Decreto-Lei n.º 83/2018,
 * WCAG 2.1 AA): stored value => label (pt-PT; lower case, it is the text the
 * Observatório expects in .conformance-output).
 *
 * @var array<string, string>
 */
    public const ACCESSIBILITY_STATUSES = [
        'full' => 'Plenamente conforme',
        'partial' => 'Parcialmente conforme',
        'none' => 'Não conforme',
    ];

/**
 * Seals of usability and accessibility: stored value => label (lower case in
 * .mr-seal, as the Observatório counts them).
 *
 * @var array<string, string>
 */
    public const SEALS = [
        'bronze' => 'Bronze',
        'prata' => 'Prata',
        'ouro' => 'Ouro',
    ];

/**
 * Evaluations of the statement: kind => definition. `selector` is the mr-*
 * class of its list; `title` the heading (pt-PT); `report` the default text of
 * the link to the report; `fields`: key => the exact name the Observatório
 * reads before the colon (null: kept, but not a field of the list).
 *
 * @var array<string, array{selector: string, title: string, report: string, required: bool, fields: array<string, string>}>
 */
    public const EVALUATIONS = [
        'automatic' => [
            'selector' => 'mr-automatic-summary',
            'title' => 'A. Avaliação automática',
            'report' => 'Relatório da avaliação automática',
            'required' => true,
            'fields' => [
                'tool' => 'Ferramenta utilizada',
                'pages' => 'Amostra',
                'summary' => 'Principais resultados (sumário)',
            ],
        ],
        'manual' => [
            'selector' => 'mr-manual-summary',
            'title' => 'B. Avaliação manual',
            'report' => 'Relatório da avaliação manual',
            'required' => true,
            'fields' => [
                'pages' => 'Amostra',
                'summary' => 'Principais resultados (sumário)',
            ],
        ],
        'users' => [
            'selector' => 'mr-users-summary',
            'title' => 'C. Testes de usabilidade com pessoas com deficiência',
            'report' => 'Relatório dos testes de usabilidade',
            'required' => false,
            'fields' => [
                'participants' => 'Caraterização dos participantes',
                'tasks' => 'Tarefas/Processos',
                'summary' => 'Principais resultados (sumário)',
            ],
        ],
    ];

/**
 * Whether a link to the complaints book is acceptable: a full https address.
 *
 * @param string $url Link.
 * @return bool
 */
    public static function isValidComplaintsBookUrl(string $url): bool {
        return preg_match('#^https://#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

/**
 * Whether a link to an evaluation report is acceptable: a page or file of the
 * site (/documentos/…, never //host) or a full https address.
 *
 * @param string $url Link.
 * @return bool
 */
    public static function isValidReportUrl(string $url): bool {
        if (preg_match('#^/(?![/\\\\])\S*$#', $url) === 1) {
            return true;
        }

        return self::isValidComplaintsBookUrl($url);
    }

/**
 * The evaluations of a tenant (column accessibility_evaluations, JSON).
 *
 * @param mixed $stored Stored value (array or JSON string).
 * @return array<string, array<string, string>> Kind => fields (only the kinds with a date).
 */
    public static function evaluations(mixed $stored): array {
        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }
        $evaluations = [];
        foreach (array_keys(self::EVALUATIONS) as $kind) {
            $evaluation = is_array($stored) && is_array($stored[$kind] ?? null) ? $stored[$kind] : [];
            if (!empty($evaluation['date'])) {
                $evaluations[$kind] = array_map('strval', $evaluation);
            }
        }

        return $evaluations;
    }

/**
 * Checks and normalizes the evaluations typed in the management (fields
 * `<kind>_<field>`, `<kind>_date`, `<kind>_report_url`, `<kind>_report_title`).
 * An evaluation with any field needs its date and the link to its report (the
 * Observatório ignores an item without a link).
 *
 * @param array<string, mixed> $data Form data.
 * @return array{0: array<string, array<string, string>>, 1: array<string, string>} The evaluations, and errors (field => message).
 */
    public static function evaluationsFromForm(array $data): array {
        $evaluations = [];
        $errors = [];
        foreach (self::EVALUATIONS as $kind => $definition) {
            $values = [];
            foreach (array_merge(['date', 'report_url', 'report_title'], array_keys($definition['fields'])) as $field) {
                $values[$field] = trim((string)($data[$kind . '_' . $field] ?? ''));
            }
            if (implode('', $values) === '') {
                continue;
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['date'])) {
                $errors[$kind . '_date'] = 'Indique a data da avaliação.';
            }
            if (!self::isValidReportUrl($values['report_url'])) {
                $errors[$kind . '_report_url'] = 'Indique a ligação para o relatório: uma página do site, começada por /, ou um endereço começado por https://';
            }
            if (isset($values['pages']) && $values['pages'] !== '' && !ctype_digit($values['pages'])) {
                $errors[$kind . '_pages'] = 'Escreva só o número de páginas.';
            }
            $evaluations[$kind] = array_filter($values, fn (string $value) => $value !== '');
        }

        return [$evaluations, $errors];
    }

}
