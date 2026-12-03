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
 * The audit_log in the platform administration (/plataforma/auditoria): every
 * entry, of the freguesias and of the platform, the latest first, filtered by
 * freguesia and by group of actions.
 */
class Audit extends App {

/**
 * Value of the freguesia filter for the entries of the platform itself.
 *
 * @var string
 */
    public const PLATFORM_FILTER = 'plataforma';

/**
 * Value of the type filter for every entry, the read accesses included (by
 * omission they are left out).
 *
 * @var string
 */
    public const ALL_FILTER = 'tudo';

/**
 * List with filters (?freguesia=<id>|plataforma, ?tipo=<group>) and pagination.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Auditoria');
        $tenantFilter = (string)$this->request->query('freguesia');
        $groupFilter = (string)$this->request->query('tipo');
        if (!isset(AuditActions::GROUPS[$groupFilter]) && $groupFilter !== self::ALL_FILTER) {
            $groupFilter = '';
        }
        $tenantOptions = [];
        foreach (TableRegistry::get('Tenancy.Tenants')->find()->select(['Tenants.id', 'Tenants.name'])->order(['Tenants.name' => 'ASC'])->hydrate(false)->toArray() as $row) {
            $tenantOptions[(string)$row['id']] = (string)$row['name'];
        }
        if ($tenantFilter !== self::PLATFORM_FILTER && !isset($tenantOptions[$tenantFilter])) {
            $tenantFilter = '';
        }

        $query = TableRegistry::get('Audit.AuditLog')->find()->order(['AuditLog.id' => 'DESC']);
        if ($tenantFilter === self::PLATFORM_FILTER) {
            $query->andWhere(['AuditLog.tenant_id IS' => null]);
        } elseif ($tenantFilter !== '') {
            $query->andWhere(['AuditLog.tenant_id' => (int)$tenantFilter]);
        }
        if ($groupFilter === '') {
            // By omission, without the entries that only record a read access (one per page seen here).
            $query->andWhere(['AuditLog.action NOT IN' => TenantAdministration::ACCESS_ACTIONS]);
        } elseif ($groupFilter !== self::ALL_FILTER) {
            $query->andWhere(AuditActions::conditions($groupFilter));
        }
        $queryString = http_build_query(array_filter(['freguesia' => $tenantFilter, 'tipo' => $groupFilter], fn (string $value) => $value !== ''));

        $groups = [];
        foreach (AuditActions::GROUPS as $key => $group) {
            $groups[$key] = $group['label'];
        }
        $this->set([
            'entries' => AuditEntries::present($this->_paginateList($query, $queryString, 30)),
            'tenant_options' => $tenantOptions,
            'tenant_filter' => $tenantFilter,
            'group_options' => $groups,
            'group_filter' => $groupFilter,
            'filtered' => $tenantFilter !== '' || $groupFilter !== '',
        ]);
    }

}
