<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Audit;

use App\Core\Auth\AutorizacaoGlobal;
use Nata\ORM\TableRegistry;
use RuntimeException;
use Throwable;

/**
 * Escrita no audit_log.
 */
class RegistoAuditoria {

/**
 * Regista o início de uma ação de administração global e devolve o id da entrada.
 *
 * @param string $acao Ação (ex. tenancy.sem_scoping).
 * @param \App\Core\Auth\AutorizacaoGlobal $autorizacao Quem pede e com que origem.
 * @param string $motivo Motivo indicado.
 * @param int|null $tenantId Freguesia sobre a qual se age, se houver.
 * @return int Id da entrada.
 * @throws \RuntimeException Se a entrada não ficar gravada (a ação não deve correr).
 */
    public static function registar(string $acao, AutorizacaoGlobal $autorizacao, string $motivo, ?int $tenantId = null): int {
        $entrada = TableRegistry::get('Audit.AuditLog')->save([
            'tenant_id' => $tenantId,
            'acao' => $acao,
            'origem_tipo' => $autorizacao->tipo,
            'origem_id' => $autorizacao->identificador,
            'motivo' => $motivo,
        ]);
        if (!$entrada || empty($entrada->id)) {
            throw new RuntimeException('Não foi possível gravar a entrada de auditoria.');
        }

        return (int)$entrada->id;
    }

/**
 * Fecha uma entrada com as operações executadas e o resultado.
 *
 * @param int $id Id da entrada.
 * @param array<int, string> $operacoes Operações (tipo e tabela) executadas.
 * @param \Throwable|null $erro Exceção que interrompeu a ação, se houver.
 * @return void
 */
    public static function concluir(int $id, array $operacoes, ?Throwable $erro = null): void {
        TableRegistry::get('Audit.AuditLog')->updateAll([
            'operacoes' => json_encode(array_values($operacoes), JSON_UNESCAPED_UNICODE),
            'sucesso' => $erro === null ? 1 : 0,
            'erro' => $erro === null ? null : mb_substr(get_class($erro) . ': ' . $erro->getMessage(), 0, 1000),
        ], ['id' => $id]);
    }

}
