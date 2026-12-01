<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * Executor de trabalhos fora do pedido HTTP (comandos, cron, filas).
 *
 * Define o tenant explicitamente para cada trabalho e limpa o TenantContext no
 * fim (finally), para que um processo longo nunca herde o tenant do trabalho
 * anterior. Código fora do HTTP nunca deve usar tabelas de domínio sem passar
 * por aqui.
 */
class ExecutorTenant {

/**
 * Executa $trabalho no contexto de $tenant.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia do trabalho.
 * @param callable $trabalho Recebe o tenant.
 * @return mixed O que $trabalho devolver.
 */
    public static function executar(Tenant $tenant, callable $trabalho): mixed {
        return TenantContext::executarCom($tenant, fn () => $trabalho($tenant));
    }

/**
 * Executa $trabalho em cada freguesia ativa, uma de cada vez.
 *
 * Uma falha numa freguesia não impede as seguintes: fica no resultado.
 *
 * @param callable $trabalho Recebe o tenant.
 * @return array<int, array{tenant: \App\Core\Tenancy\Model\Entity\Tenant, resultado: mixed, erro: ?\Throwable}>
 */
    public static function paraCadaTenant(callable $trabalho): array {
        $resultados = [];
        foreach (TableRegistry::get('Tenancy.Tenants')->ativos() as $tenant) {
            $resultado = null;
            $erro = null;
            try {
                $resultado = self::executar($tenant, $trabalho);
            } catch (Throwable $throwable) {
                $erro = $throwable;
            }
            $resultados[] = ['tenant' => $tenant, 'resultado' => $resultado, 'erro' => $erro];
        }

        return $resultados;
    }

}
