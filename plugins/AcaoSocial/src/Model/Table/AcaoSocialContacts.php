<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace AcaoSocial\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * The record of the contacts with a household (meetings, home visits,
 * calls, referrals): table acao_social_contacts (domain table, scoped by
 * tenant).
 */
class AcaoSocialContacts extends TenantScopedTable {

/**
 * The kinds of contact.
 *
 * @var array<string, string>
 */
    public const KINDS = [
        'meeting' => 'Atendimento',
        'home_visit' => 'Visita domiciliária',
        'phone' => 'Telefone',
        'referral' => 'Encaminhamento',
    ];

}
