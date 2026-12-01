<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Auth;

use App\Core\Auth\Middleware\SessaoTenant;
use Nata\Core\Configure;
use TestCase\DatabaseTestCase;
use TestCase\SessaoMemoria;

/**
 * Sessões ligadas à freguesia (ou à plataforma) onde foram criadas, e cookie só do host.
 *
 * Usa a SessaoMemoria (várias sessões independentes e contagem de renovações);
 * o teste HTTP completo está em Http\LoginHttpTest.
 */
class SessaoTenantTest extends DatabaseTestCase {

/**
 * Uma sessão criada em vale-exemplo.localhost não autentica noutra freguesia.
 *
 * @return void
 */
    public function testSessaoDeOutraFreguesiaEDestruida(): void {
        $valeExemplo = $this->criarTenant('vale-exemplo', ['dominio' => 'vale-exemplo.localhost']);
        $outra = $this->criarTenant('outra');

        $sessao = new SessaoMemoria();
        $this->comTenant($valeExemplo, function () use ($sessao) {
            SessaoTenant::associar($sessao);
            $sessao->write('Auth.utilizador_id', 7);
        });
        $this->assertSame((int)$valeExemplo->id, $sessao->read(SessaoTenant::CHAVE));
        $this->assertSame(1, $sessao->renovacoes, 'Associar a sessão renova o id.');

        $this->assertFalse($this->comTenant($valeExemplo, fn () => SessaoTenant::verificar($sessao)));
        $this->assertSame(7, $sessao->read('Auth.utilizador_id'));

        $this->assertTrue($this->comTenant($outra, fn () => SessaoTenant::verificar($sessao)));
        $this->assertNull($sessao->read('Auth.utilizador_id'));
        $this->assertNull($sessao->read(SessaoTenant::CHAVE));
    }

/**
 * Uma sessão sem freguesia (anónima) não é tocada.
 *
 * @return void
 */
    public function testSessaoSemFreguesiaNaoETocada(): void {
        $tenant = $this->criarTenant('anonima');
        $sessao = new SessaoMemoria();
        $sessao->write('Preferencias.tema', 'claro');

        $this->assertFalse($this->comTenant($tenant, fn () => SessaoTenant::verificar($sessao)));
        $this->assertSame('claro', $sessao->read('Preferencias.tema'));
    }

/**
 * Uma sessão da plataforma num host de freguesia, ou de uma freguesia no host
 * da plataforma, é destruída.
 *
 * @return void
 */
    public function testSessoesDeOutraAreaSaoDestruidas(): void {
        $tenant = $this->criarTenant('area');

        $daPlataforma = new SessaoMemoria();
        $daPlataforma->write(SessaoTenant::CHAVE_PLATAFORMA, 1);
        $this->assertTrue($this->comTenant($tenant, fn () => SessaoTenant::verificar($daPlataforma)));

        $daFreguesia = new SessaoMemoria();
        $daFreguesia->write(SessaoTenant::CHAVE, (int)$tenant->id);
        $this->assertTrue(SessaoTenant::verificar($daFreguesia), 'Sem freguesia (host da plataforma), uma sessão de freguesia é destruída.');
    }

/**
 * Cookie de sessão: só do host (sem Domain), Secure, HttpOnly, SameSite=Lax.
 *
 * @return void
 */
    public function testCookieDeSessao(): void {
        $configuracao = Configure::read('Session');

        $this->assertArrayNotHasKey('cookieDomain', $configuracao);
        $this->assertArrayNotHasKey('session.cookie_domain', $configuracao['ini']);
        $this->assertSame(1, $configuracao['ini']['session.cookie_secure']);
        $this->assertSame(1, $configuracao['ini']['session.cookie_httponly']);
        $this->assertSame('Lax', $configuracao['ini']['session.cookie_samesite']);
    }

}
