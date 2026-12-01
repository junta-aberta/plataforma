<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Permissões por módulo de cada utilizador (ex. acao_social/ver), exigidas para dados sensíveis além do papel. Tabela de domínio.
 */
class UtilizadorPermissoes extends TenantScopedTable {}
