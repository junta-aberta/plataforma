<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Audit\Model\Table;

use Nata\ORM\Table;

/**
 * Registo de auditoria da plataforma (tabela global: tenant_id pode ser NULL).
 *
 * Guarda, entre outras, cada desativação do scoping de tenant e cada ação de
 * administração global sobre uma freguesia.
 */
class AuditLog extends Table {}
