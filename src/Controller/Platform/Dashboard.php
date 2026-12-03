<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Platform;

use App\Core\Audit\AuditActions;
use App\Core\Audit\AuditEntries;
use App\Core\Tenancy\TenantAdministration;
use Nata\ORM\TableRegistry;

/**
 * Home page of the platform administration (/plataforma): the state of the
 * installation at a glance (freguesias active and deactivated, without a junta
 * admin, failed logins of the last 24 hours), the latest freguesias and the
 * latest activity.
 */
class Dashboard extends App {

/**
 * Hours of the failed-logins tile.
 *
 * @var int
 */
    public const FAILURE_HOURS = 24;

/**
 * The dashboard (only with password and 2FA: without them, the Auth component
 * redirects to the login).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Painel');
        $tenants = TableRegistry::get('Tenancy.Tenants');
        $counts = TenantAdministration::counts($this->_authorization());
        $active = 0;
        $inactive = 0;
        $withoutAdmin = 0;
        foreach ($tenants->find()->select(['Tenants.id', 'Tenants.active'])->hydrate(false)->toArray() as $row) {
            if ($row['active']) {
                $active++;
                if (($counts[(int)$row['id']]['admins'] ?? 0) === 0) {
                    $withoutAdmin++;
                }
            } else {
                $inactive++;
            }
        }
        $failures = TableRegistry::get('Audit.AuditLog')->find()->where([
            'AuditLog.action IN' => AuditActions::FAILURES,
            'AuditLog.created >=' => gmdate('Y-m-d H:i:s', time() - self::FAILURE_HOURS * 3600),
        ])->count();

        $this->set([
            'admin' => $this->_admin,
            'tiles' => [
                ['value' => $active, 'label' => $active === 1 ? 'freguesia ativa' : 'freguesias ativas', 'url' => '/plataforma/freguesias?estado=ativas', 'tone' => ''],
                ['value' => $withoutAdmin, 'label' => 'ativas sem administrador da junta', 'url' => '/plataforma/freguesias?estado=sem-administrador', 'tone' => $withoutAdmin > 0 ? 'attention' : ''],
                ['value' => $inactive, 'label' => $inactive === 1 ? 'freguesia desativada' : 'freguesias desativadas', 'url' => '/plataforma/freguesias?estado=desativadas', 'tone' => ''],
                ['value' => $failures, 'label' => sprintf('entradas recusadas nas últimas %d horas', self::FAILURE_HOURS), 'url' => '/plataforma/auditoria?tipo=entradas', 'tone' => $failures > 0 ? 'attention' : ''],
            ],
            'recent_tenants' => $tenants->find()->order(['Tenants.id' => 'DESC'])->limit(5)->toArray(),
            'counts' => $counts,
            'activity' => AuditEntries::present(TenantAdministration::activity(null, 8)),
        ]);
    }

}
