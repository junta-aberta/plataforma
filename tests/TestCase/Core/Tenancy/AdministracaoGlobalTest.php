<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Command\App as Comando;
use App\Core\Auth\AutorizacaoGlobal;
use App\Core\Tenancy\Exception\TenantViolacaoException;
use App\Core\Tenancy\TenantContext;
use Error;
use LogicException;
use Nata\ORM\TableRegistry;
use RuntimeException;
use TestCase\DatabaseTestCase;

/**
 * Desativação do scoping e ação sobre outra freguesia: só com AutorizacaoGlobal,
 * sempre registadas no audit_log.
 */
class AdministracaoGlobalTest extends DatabaseTestCase {

/**
 * semScoping lê todas as freguesias e regista a ação e as operações.
 *
 * @return void
 */
    public function testSemScopingFicaNoAuditLog(): void {
        $tenantA = $this->criarTenant('admin-a');
        $tenantB = $this->criarTenant('admin-b');
        $this->comTenant($tenantA, fn () => $this->_noticias()->save(['titulo' => 'A', 'slug' => 'a']));
        $this->comTenant($tenantB, fn () => $this->_noticias()->save(['titulo' => 'B', 'slug' => 'b']));

        $total = TenantContext::semScoping($this->_autorizacao(), 'Contagem global para o relatório', fn () => $this->_noticias()->find()->count());
        $this->assertSame(2, $total);
        $this->assertFalse(TenantContext::semScopingAtivo());

        $entrada = self::_ligacao()->fetchAssociative('SELECT * FROM audit_log ORDER BY id DESC LIMIT 1');
        $this->assertSame('tenancy.sem_scoping', $entrada['acao']);
        $this->assertSame(AutorizacaoGlobal::CONSOLA, $entrada['origem_tipo']);
        $this->assertSame(Comando::class, $entrada['origem_id']);
        $this->assertSame('Contagem global para o relatório', $entrada['motivo']);
        $this->assertNull($entrada['tenant_id']);
        $this->assertSame(1, (int)$entrada['sucesso']);
        $this->assertSame(['select noticias'], json_decode($entrada['operacoes'], true));
    }

/**
 * executarComo age sobre uma freguesia concreta, com scoping, e fica registado.
 *
 * @return void
 */
    public function testExecutarComoFicaNoAuditLog(): void {
        $tenantA = $this->criarTenant('como-a');
        $tenantB = $this->criarTenant('como-b');
        $this->comTenant($tenantB, fn () => $this->_noticias()->save(['titulo' => 'B', 'slug' => 'b']));

        [$contagemB, $tenantDepois] = $this->comTenant($tenantA, function () use ($tenantB) {
            $contagem = TenantContext::executarComo($tenantB, $this->_autorizacao(), 'Suporte à freguesia B', fn () => $this->_noticias()->find()->count());

            return [$contagem, TenantContext::id()];
        });

        $this->assertSame(1, $contagemB);
        $this->assertSame((int)$tenantA->id, $tenantDepois, 'Depois de executarComo, o tenant anterior é reposto.');
        $entrada = self::_ligacao()->fetchAssociative('SELECT * FROM audit_log ORDER BY id DESC LIMIT 1');
        $this->assertSame('tenancy.executar_como', $entrada['acao']);
        $this->assertSame((int)$tenantB->id, (int)$entrada['tenant_id']);
    }

/**
 * Uma exceção dentro do bloco fica registada e o contexto anterior é reposto.
 *
 * @return void
 */
    public function testErroNoBlocoFicaRegistado(): void {
        try {
            TenantContext::semScoping($this->_autorizacao(), 'Manutenção', function () {
                throw new RuntimeException('Falhou a meio');
            });
            $this->fail('A exceção devia propagar.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Falhou a meio', $exception->getMessage());
        }

        $this->assertFalse(TenantContext::semScopingAtivo());
        $entrada = self::_ligacao()->fetchAssociative('SELECT * FROM audit_log ORDER BY id DESC LIMIT 1');
        $this->assertSame(0, (int)$entrada['sucesso']);
        $this->assertStringContainsString('Falhou a meio', $entrada['erro']);
    }

/**
 * Sem scoping, um insert numa tabela de domínio continua a exigir tenant_id.
 *
 * @return void
 */
    public function testSemScopingInsertExigeTenantId(): void {
        $tenant = $this->criarTenant('insert-global');

        try {
            TenantContext::semScoping($this->_autorizacao(), 'Importação', fn () => $this->_noticias()->save(['titulo' => 'x', 'slug' => 'x']));
            $this->fail('Devia exigir tenant_id.');
        } catch (TenantViolacaoException $exception) {
            $this->assertStringContainsString('tenant_id', $exception->getMessage());
        }

        $noticia = TenantContext::semScoping($this->_autorizacao(), 'Importação', fn () => $this->_noticias()->save(['tenant_id' => $tenant->id, 'titulo' => 'x', 'slug' => 'x']));
        $this->assertSame((int)$tenant->id, (int)$noticia->tenant_id);
    }

/**
 * Sem motivo, a administração global é recusada antes de correr.
 *
 * @return void
 */
    public function testSemMotivoERecusado(): void {
        $this->expectException(LogicException::class);
        TenantContext::semScoping($this->_autorizacao(), '  ', fn () => null);
    }

/**
 * AutorizacaoGlobal não pode ser criada diretamente.
 *
 * @return void
 */
    public function testAutorizacaoNaoSeCriaDiretamente(): void {
        $this->expectException(Error::class);
        new AutorizacaoGlobal('consola', 'x');
    }

/**
 * Autorização de consola para os testes.
 *
 * @return \App\Core\Auth\AutorizacaoGlobal
 */
    private function _autorizacao(): AutorizacaoGlobal {
        return AutorizacaoGlobal::paraConsola(new Comando());
    }

/**
 * Tabela de notícias.
 *
 * @return \Domain\Noticias\Model\Table\Noticias
 */
    private function _noticias() {
        return TableRegistry::get('Noticias.Noticias');
    }

}
