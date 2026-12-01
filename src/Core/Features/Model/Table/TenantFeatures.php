<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Features\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Features (módulos) ativas por freguesia, com configuração própria em JSON.
 *
 * Tabela de domínio: cada freguesia só vê as suas linhas.
 */
class TenantFeatures extends TenantScopedTable {}
