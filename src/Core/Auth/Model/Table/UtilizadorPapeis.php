<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Papéis de cada utilizador (fregues, funcionario, executivo, administrador_junta). Tabela de domínio.
 */
class UtilizadorPapeis extends TenantScopedTable {}
