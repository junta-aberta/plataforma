<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Audit\RegistoAuditoria;
use App\Core\Auth\AutorizacaoGlobal;
use App\Core\Tenancy\Exception\TenantContextAusenteException;
use App\Core\Tenancy\Model\Entity\Tenant;
use LogicException;
use Throwable;

/**
 * Tenant (freguesia) do pedido ou do trabalho em curso.
 *
 * Todas as tabelas de domínio filtram por este tenant (TenantScopedQuery). Sem
 * tenant definido, nenhuma query a uma tabela de domínio corre: o contexto falha
 * fechado.
 *
 * O tenant só é definido por blocos com início e fim garantido:
 *  - executarCom(): o middleware ResolverTenant (pedido HTTP), o ExecutorTenant
 *    (comandos e trabalhos) e os testes. Não aceita trocar de tenant a meio.
 *  - executarComo() e semScoping(): administração global, com AutorizacaoGlobal,
 *    sempre registados no audit_log.
 * No fim de cada bloco (finally) o estado anterior é reposto, para que um processo
 * longo nunca herde o tenant do trabalho anterior.
 */
class TenantContext {

/**
 * Tenant atual, ou null.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant|null
 */
    private static ?Tenant $_tenant = null;

/**
 * True enquanto corre um bloco semScoping().
 *
 * @var bool
 */
    private static bool $_semScoping = false;

/**
 * Id da entrada do audit_log do bloco global em curso (semScoping/executarComo).
 *
 * @var int|null
 */
    private static ?int $_auditoriaId = null;

/**
 * Operações (tipo e tabela) executadas no bloco global em curso.
 *
 * @var array<int, string>
 */
    private static array $_operacoes = [];

/**
 * Tenant atual.
 *
 * @return \App\Core\Tenancy\Model\Entity\Tenant
 * @throws \App\Core\Tenancy\Exception\TenantContextAusenteException Sem tenant definido.
 */
    public static function atual(): Tenant {
        if (self::$_tenant === null) {
            throw new TenantContextAusenteException();
        }

        return self::$_tenant;
    }

/**
 * Id do tenant atual.
 *
 * @return int
 * @throws \App\Core\Tenancy\Exception\TenantContextAusenteException Sem tenant definido.
 */
    public static function id(): int {
        return (int)self::atual()->id;
    }

/**
 * Se há um tenant definido.
 *
 * @return bool
 */
    public static function definido(): bool {
        return self::$_tenant !== null;
    }

/**
 * Se o scoping está desativado (bloco semScoping em curso).
 *
 * @return bool
 */
    public static function semScopingAtivo(): bool {
        return self::$_semScoping;
    }

/**
 * Executa $bloco com $tenant como tenant atual e limpa o contexto no fim, mesmo
 * com exceção.
 *
 * Não pode ser chamado com outro tenant já definido: trocar de freguesia a meio
 * de um pedido ou de um trabalho só é possível com executarComo().
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant do pedido ou do trabalho.
 * @param callable $bloco Código a executar.
 * @return mixed O que $bloco devolver.
 * @throws \LogicException Se já houver um tenant ou um bloco global em curso.
 */
    public static function executarCom(Tenant $tenant, callable $bloco): mixed {
        if (self::$_tenant !== null || self::$_semScoping) {
            throw new LogicException('Já existe um tenant definido: não é possível trocar de tenant sem AutorizacaoGlobal.');
        }
        if (empty($tenant->id)) {
            throw new LogicException('Tenant sem id.');
        }

        self::$_tenant = $tenant;
        try {
            return $bloco();
        } finally {
            self::$_tenant = null;
        }
    }

/**
 * Executa $bloco como se o pedido fosse da freguesia $tenant (administração global).
 *
 * O scoping continua ativo, mas para $tenant. Fica registado no audit_log.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia sobre a qual se age.
 * @param \App\Core\Auth\AutorizacaoGlobal $autorizacao Quem pede e com que origem.
 * @param string $motivo Porque é preciso (fica no audit_log).
 * @param callable $bloco Código a executar.
 * @return mixed O que $bloco devolver.
 */
    public static function executarComo(Tenant $tenant, AutorizacaoGlobal $autorizacao, string $motivo, callable $bloco): mixed {
        return self::_blocoGlobal('tenancy.executar_como', $tenant, false, $autorizacao, $motivo, $bloco);
    }

/**
 * Executa $bloco sem scoping de tenant (administração global).
 *
 * Fica registado no audit_log, com cada operação (tipo e tabela) executada.
 * Mesmo sem scoping, um INSERT numa tabela de domínio continua a exigir tenant_id.
 *
 * @param \App\Core\Auth\AutorizacaoGlobal $autorizacao Quem pede e com que origem.
 * @param string $motivo Porque é preciso (fica no audit_log).
 * @param callable $bloco Código a executar.
 * @return mixed O que $bloco devolver.
 */
    public static function semScoping(AutorizacaoGlobal $autorizacao, string $motivo, callable $bloco): mixed {
        return self::_blocoGlobal('tenancy.sem_scoping', null, true, $autorizacao, $motivo, $bloco);
    }

/**
 * Regista uma operação executada durante um bloco global (chamado pela query).
 *
 * @param string $operacao Tipo de operação e tabela, ex. "update noticias".
 * @return void
 */
    public static function registarOperacao(string $operacao): void {
        if (self::$_auditoriaId === null) {
            return;
        }
        self::$_operacoes[] = $operacao;
    }

/**
 * Corre um bloco de administração global, registado no audit_log, e repõe o
 * contexto anterior no fim.
 *
 * @param string $acao Ação registada no audit_log.
 * @param \App\Core\Tenancy\Model\Entity\Tenant|null $tenant Tenant a usar, ou null.
 * @param bool $semScoping Se o scoping fica desativado.
 * @param \App\Core\Auth\AutorizacaoGlobal $autorizacao Autorização de administração global.
 * @param string $motivo Motivo (obrigatório).
 * @param callable $bloco Código a executar.
 * @return mixed O que $bloco devolver.
 * @throws \LogicException Sem motivo.
 */
    private static function _blocoGlobal(string $acao, ?Tenant $tenant, bool $semScoping, AutorizacaoGlobal $autorizacao, string $motivo, callable $bloco): mixed {
        if (trim($motivo) === '') {
            throw new LogicException('A administração global exige um motivo.');
        }

        $anterior = [self::$_tenant, self::$_semScoping, self::$_auditoriaId, self::$_operacoes];

        // A entrada é escrita antes de o bloco correr: se falhar, o bloco não corre.
        $auditoriaId = RegistoAuditoria::registar($acao, $autorizacao, $motivo, $tenant?->id === null ? null : (int)$tenant->id);

        self::$_tenant = $tenant;
        self::$_semScoping = $semScoping;
        self::$_auditoriaId = $auditoriaId;
        self::$_operacoes = [];

        $erro = null;
        try {
            return $bloco();
        } catch (Throwable $throwable) {
            $erro = $throwable;
            throw $throwable;
        } finally {
            $operacoes = self::$_operacoes;
            [self::$_tenant, self::$_semScoping, self::$_auditoriaId, self::$_operacoes] = $anterior;
            RegistoAuditoria::concluir($auditoriaId, $operacoes, $erro);
        }
    }

}
