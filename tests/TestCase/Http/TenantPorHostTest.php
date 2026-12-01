<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Tenancy\Middleware\ResolverTenant;
use App\Core\Tenancy\TenantContext;
use NotFoundException;
use TestCase\DatabaseTestCase;
use TestCase\HttpRequests;

/**
 * Resolução da freguesia pelo host e features por freguesia.
 */
class TenantPorHostTest extends DatabaseTestCase {

    use HttpRequests;

/**
 * Domínio próprio e subdomínio da plataforma levam à mesma freguesia; a página
 * mostra a sua identidade.
 *
 * @return void
 */
    public function testDominioProprioESubdominio(): void {
        $this->criarTenant('vale', ['nome' => 'Freguesia de Vale Teste', 'dominio' => 'junta.vale-teste.pt']);

        foreach (['junta.vale-teste.pt', 'JUNTA.Vale-Teste.pt:443', 'vale.junta-aberta.test'] as $host) {
            $this->get($host, '/');
            $this->assertSame(200, $this->_response->statusCode(), $host);
            $this->assertStringContainsString('Freguesia de Vale Teste', $this->corpo(), $host);
        }
        $this->assertFalse(TenantContext::definido());
    }

/**
 * Host sem freguesia: 404 antes de qualquer controlador.
 *
 * @return void
 */
    public function testHostSemFreguesiaDa404(): void {
        $this->criarTenant('vale');

        foreach (['outro.localhost', 'vale.junta-aberta.test.evil.pt', 'a.vale.junta-aberta.test', 'junta-aberta.test'] as $host) {
            try {
                $this->get($host, '/');
                $this->fail($host . ' devia dar 404.');
            } catch (NotFoundException $exception) {
                $this->assertSame(404, $exception->getCode());
            }
        }
    }

/**
 * Freguesia inativa: 404.
 *
 * @return void
 */
    public function testFreguesiaInativaDa404(): void {
        $this->criarTenant('inativa', ['ativo' => 0]);

        $this->expectException(NotFoundException::class);
        $this->get('inativa.localhost', '/');
    }

/**
 * Normalização do host.
 *
 * @return void
 */
    public function testNormalizacaoDoHost(): void {
        $this->assertSame('junta.exemplo.pt', ResolverTenant::normalizarHost(' Junta.Exemplo.PT:8080 '));
        $this->assertSame('vale', ResolverTenant::slugDoSubdominio('vale.junta-aberta.test'));
        $this->assertNull(ResolverTenant::slugDoSubdominio('a.b.junta-aberta.test'));
        $this->assertNull(ResolverTenant::slugDoSubdominio('junta-aberta.test'));
    }

/**
 * Rotas de uma feature desativada dão 404; ativas dão 200. A página inicial só
 * mostra as secções das features ativas.
 *
 * @return void
 */
    public function testFeaturesPorFreguesia(): void {
        $comNoticias = $this->criarTenant('com-noticias');
        $semNoticias = $this->criarTenant('sem-noticias');
        $this->definirFeatures($comNoticias, ['noticias' => true, 'avisos' => true, 'agenda' => false]);
        $this->definirFeatures($semNoticias, ['noticias' => false, 'avisos' => false, 'agenda' => true]);

        $this->get('com-noticias.localhost', '/noticias');
        $this->assertSame(200, $this->_response->statusCode());

        try {
            $this->get('sem-noticias.localhost', '/noticias');
            $this->fail('Feature desativada devia dar 404.');
        } catch (NotFoundException $exception) {
            $this->assertSame(404, $exception->getCode());
        }

        $this->get('com-noticias.localhost', '/');
        $this->assertStringContainsString('id="noticias"', $this->corpo());
        $this->assertStringContainsString('id="avisos-urgentes"', $this->corpo());
        $this->assertStringNotContainsString('id="agenda"', $this->corpo());
        $this->assertStringContainsString('href="/noticias"', $this->corpo());

        $this->get('sem-noticias.localhost', '/');
        $this->assertStringNotContainsString('id="noticias"', $this->corpo());
        $this->assertStringNotContainsString('id="avisos-urgentes"', $this->corpo());
        $this->assertStringContainsString('id="agenda"', $this->corpo());
        $this->assertStringNotContainsString('href="/noticias"', $this->corpo());
    }

/**
 * Sem linha em tenant_features, a feature está desativada.
 *
 * @return void
 */
    public function testFeatureSemConfiguracaoEstaDesativada(): void {
        $this->criarTenant('nova');

        $this->expectException(NotFoundException::class);
        $this->get('nova.localhost', '/agenda');
    }

}
