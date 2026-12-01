<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Audit;

use App\Core\Auth\Ator;
use App\Core\Auth\AutorizacaoGlobal;
use Nata\Core\Configure;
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
 * Regista um evento (login, logout, falha de login, alteração de papéis…).
 *
 * @param string $acao Ação (ex. auth.login).
 * @param \App\Core\Auth\Ator $ator Quem fez a ação.
 * @param int|null $tenantId Freguesia, se houver.
 * @param string $descricao Descrição curta (coluna motivo).
 * @param array $detalhes Detalhes (JSON). Nunca dados pessoais em claro: usar HMAC.
 * @param string|null $ip IP do pedido.
 * @param bool $sucesso Se a ação teve sucesso.
 * @return int Id da entrada.
 * @throws \RuntimeException Se a entrada não ficar gravada.
 */
    public static function evento(string $acao, Ator $ator, ?int $tenantId, string $descricao, array $detalhes = [], ?string $ip = null, bool $sucesso = true): int {
        $entrada = TableRegistry::get('Audit.AuditLog')->save([
            'tenant_id' => $tenantId,
            'acao' => $acao,
            'origem_tipo' => $ator->tipo,
            'origem_id' => $ator->identificador,
            'motivo' => mb_substr($descricao, 0, 500),
            'ip' => $ip === null ? null : mb_substr($ip, 0, 45),
            'detalhes' => $detalhes === [] ? null : $detalhes,
            'sucesso' => $sucesso ? 1 : 0,
        ]);
        if (!$entrada || empty($entrada->id)) {
            throw new RuntimeException('Não foi possível gravar a entrada de auditoria.');
        }

        return (int)$entrada->id;
    }

/**
 * Apaga as entradas mais antigas do que o prazo de conservação de cada ação
 * (Auditoria.conservacaoDias).
 *
 * @param int|null $agora Instante de referência (timestamp; por omissão, agora).
 * @return array<string, int> Entradas apagadas por ação.
 */
    public static function aplicarConservacao(?int $agora = null): array {
        $agora ??= time();
        $apagadas = [];
        foreach ((array)Configure::read('Auditoria.conservacaoDias') as $acao => $dias) {
            $limite = gmdate('Y-m-d H:i:s', $agora - (int)$dias * 86400);
            $apagadas[$acao] = (int)TableRegistry::get('Audit.AuditLog')->deleteAll([
                'acao' => $acao,
                'created <' => $limite,
            ]);
        }

        return $apagadas;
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
