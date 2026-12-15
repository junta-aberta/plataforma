<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Audit;

/**
 * Names in words of the actions of the audit_log, and their groups, for the
 * activity lists of the platform administration. The stored action stays in
 * English (auth.login, tenancy.tenant_created…); an action without a label is
 * shown as stored.
 */
final class AuditActions {

/**
 * Action => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const LABELS = [
        'auth.login' => 'Entrada',
        'auth.logout' => 'Saída',
        'auth.login_failed' => 'Entrada recusada',
        'auth.2fa_failed' => 'Código de verificação recusado',
        'auth.2fa_configured' => 'Verificação em dois passos configurada',
        'auth.registered' => 'Conta de freguês criada',
        'auth.register_ip' => 'Pedidos de conta a mais (IP)',
        'auth.register_email' => 'Pedidos de conta a mais (email)',
        'auth.account_created' => 'Conta de gestão criada',
        'auth.account_activated' => 'Conta ativada',
        'auth.account_deactivated' => 'Conta desativada',
        'auth.role_assigned' => 'Papel atribuído',
        'auth.role_revoked' => 'Papel retirado',
        'auth.permission_granted' => 'Permissão dada',
        'auth.permission_revoked' => 'Permissão retirada',
        'auth.password_link_created' => 'Link de palavra-passe enviado',
        'auth.password_set' => 'Palavra-passe definida',
        'auth.platform_admin_created' => 'Administrador da plataforma criado',
        'installation.file_set' => 'Ficheiro da instalação definido',
        'installation.file_removed' => 'Ficheiro da instalação retirado',
        'tenancy.tenant_created' => 'Freguesia criada',
        'tenancy.tenant_updated' => 'Dados da freguesia alterados',
        'tenancy.tenant_activated' => 'Freguesia ativada',
        'tenancy.tenant_deactivated' => 'Freguesia desativada',
        'tenancy.tenant_imported' => 'Freguesia importada de uma exportação',
        'tenancy.features_changed' => 'Módulos alterados',
        'tenancy.run_as' => 'Acesso aos dados da freguesia',
        'tenancy.without_scoping' => 'Acesso global',
        'tenant.settings_changed' => 'Dados alterados pela junta',
        'tenant.information_changed' => 'Informação legal alterada',
        'tenant.facebook_connected' => 'Página do Facebook ligada',
        'tenant.facebook_disconnected' => 'Página do Facebook desligada',
        'tenant.export_requested' => 'Exportação dos dados pedida',
        'tenant.export_downloaded' => 'Exportação dos dados descarregada',
    ];

/**
 * Groups of the filter of the audit page: key (in the URL) => label and the
 * action prefixes or actions of the group.
 *
 * @var array<string, array{label: string, actions: array<int, string>}>
 */
    public const GROUPS = [
        'freguesias' => [
            'label' => 'Freguesias e módulos',
            'actions' => ['tenancy.tenant_', 'tenancy.features_changed', 'tenant.'],
        ],
        'contas' => [
            'label' => 'Contas, papéis e permissões',
            'actions' => ['auth.account_', 'auth.role_', 'auth.permission_', 'auth.password_', 'auth.registered', 'auth.platform_admin_created'],
        ],
        'entradas' => [
            'label' => 'Entradas e saídas',
            'actions' => ['auth.login', 'auth.login_failed', 'auth.logout', 'auth.2fa_', 'auth.register_'],
        ],
        'acessos' => [
            'label' => 'Acessos globais aos dados',
            'actions' => ['tenancy.run_as', 'tenancy.without_scoping'],
        ],
    ];

/**
 * Actions whose stored description says what changed, in pt-PT (shown in the
 * activity summaries; the descriptions of the other actions are technical).
 *
 * @var array<int, string>
 */
    public const DESCRIBED = ['tenancy.tenant_updated', 'tenancy.tenant_imported', 'tenancy.features_changed', 'tenancy.run_as', 'tenancy.without_scoping'];

/**
 * Failures shown on the dashboard (security).
 *
 * @var array<int, string>
 */
    public const FAILURES = ['auth.login_failed', 'auth.2fa_failed'];

/**
 * Label of an action.
 *
 * @param string $action Stored action.
 * @return string
 */
    public static function label(string $action): string {
        return self::LABELS[$action] ?? $action;
    }

/**
 * Conditions (for a query of Audit.AuditLog) of the actions of a group: an
 * entry ending in "_" or "." is a prefix, the others exact actions.
 *
 * @param string $group Key of GROUPS.
 * @return array ORM conditions (an OR); empty for an unknown group.
 */
    public static function conditions(string $group): array {
        if (!isset(self::GROUPS[$group])) {
            return [];
        }
        $conditions = [];
        foreach (self::GROUPS[$group]['actions'] as $action) {
            if (str_ends_with($action, '_') || str_ends_with($action, '.')) {
                $conditions[] = ['AuditLog.action LIKE' => str_replace('_', '\_', $action) . '%'];
            } else {
                $conditions[] = ['AuditLog.action' => $action];
            }
        }

        return ['OR' => $conditions];
    }

}
