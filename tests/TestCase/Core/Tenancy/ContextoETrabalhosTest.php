<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Core\Cache\CacheTenant;
use App\Core\Tenancy\Exception\TenantContextAusenteException;
use App\Core\Tenancy\ExecutorTenant;
use App\Core\Tenancy\TenantContext;
use LogicException;
use Nata\ORM\TableRegistry;
use RuntimeException;
use TestCase\DatabaseTestCase;

/**
 * TenantContext, trabalhos fora do pedido HTTP e cache por tenant.
 */
class ContextoETrabalhosTest extends DatabaseTestCase {

/**
 * Não se troca de tenant a meio sem AutorizacaoGlobal.
 *
 * @return void
 */
    public function testNaoTrocaDeTenantAMeio(): void {
        $tenantA = $this->criarTenant('troca-a');
        $tenantB = $this->criarTenant('troca-b');

        $this->expectException(LogicException::class);
        $this->comTenant($tenantA, fn () => TenantContext::executarCom($tenantB, fn () => null));
    }

/**
 * O contexto fica limpo depois de uma exceção.
 *
 * @return void
 */
    public function testContextoLimpoDepoisDeExcecao(): void {
        $tenant = $this->criarTenant('excecao');
        try {
            $this->comTenant($tenant, function () {
                throw new RuntimeException('falha');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('falha', $exception->getMessage());
        }

        $this->assertFalse(TenantContext::definido());
        $this->expectException(TenantContextAusenteException::class);
        TenantContext::id();
    }

/**
 * Trabalhos seguidos nunca herdam o tenant do anterior, mesmo quando este falha.
 *
 * @return void
 */
    public function testTrabalhosNaoHerdamOTenantAnterior(): void {
        $tenantA = $this->criarTenant('job-a');
        $tenantB = $this->criarTenant('job-b');

        try {
            ExecutorTenant::executar($tenantA, function () {
                TableRegistry::get('Noticias.Noticias')->save(['titulo' => 'Job A', 'slug' => 'job-a']);
                throw new RuntimeException('o trabalho de A falhou');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('o trabalho de A falhou', $exception->getMessage());
        }
        $this->assertFalse(TenantContext::definido());

        $vistoEmB = ExecutorTenant::executar($tenantB, fn ($tenant) => [TenantContext::id(), TableRegistry::get('Noticias.Noticias')->find()->count()]);
        $this->assertSame([(int)$tenantB->id, 0], $vistoEmB);
        $this->assertFalse(TenantContext::definido());
    }

/**
 * paraCadaTenant corre em cada freguesia ativa e continua depois de uma falha.
 *
 * @return void
 */
    public function testParaCadaTenantContinuaDepoisDeUmaFalha(): void {
        $tenantA = $this->criarTenant('cada-a');
        $tenantB = $this->criarTenant('cada-b');
        $this->criarTenant('cada-inativa', ['ativo' => 0]);

        $resultados = ExecutorTenant::paraCadaTenant(function ($tenant) use ($tenantA) {
            if ((int)$tenant->id === (int)$tenantA->id) {
                throw new RuntimeException('falha em A');
            }

            return TenantContext::id();
        });

        $this->assertCount(2, $resultados);
        $this->assertSame('falha em A', $resultados[0]['erro']->getMessage());
        $this->assertSame((int)$tenantB->id, $resultados[1]['resultado']);
        $this->assertNull($resultados[1]['erro']);
        $this->assertFalse(TenantContext::definido());
    }

/**
 * A mesma chave de cache guarda valores diferentes em cada freguesia.
 *
 * @return void
 */
    public function testCacheEPorTenant(): void {
        $tenantA = $this->criarTenant('cache-a');
        $tenantB = $this->criarTenant('cache-b');

        $this->comTenant($tenantA, fn () => CacheTenant::write('destaques', 'de A'));
        $this->comTenant($tenantB, fn () => CacheTenant::write('destaques', 'de B'));

        $this->assertSame('de A', $this->comTenant($tenantA, fn () => CacheTenant::read('destaques')));
        $this->assertSame('de B', $this->comTenant($tenantB, fn () => CacheTenant::read('destaques')));
        $this->assertNotSame(
            $this->comTenant($tenantA, fn () => CacheTenant::chave('destaques')),
            $this->comTenant($tenantB, fn () => CacheTenant::chave('destaques'))
        );

        $this->expectException(TenantContextAusenteException::class);
        CacheTenant::read('destaques');
    }

}
