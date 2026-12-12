<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace AcaoSocial\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * The supports given to a household: table acao_social_supports (domain
 * table, scoped by tenant).
 */
class AcaoSocialSupports extends TenantScopedTable {

/**
 * The kinds of support.
 *
 * @var array<string, string>
 */
    public const KINDS = [
        'food' => 'Alimentação (cabaz, refeições)',
        'medicines' => 'Medicamentos e saúde',
        'school' => 'Material escolar e estudos',
        'transport' => 'Transporte',
        'housing' => 'Habitação, água, luz e gás',
        'other' => 'Outro apoio',
    ];

}
