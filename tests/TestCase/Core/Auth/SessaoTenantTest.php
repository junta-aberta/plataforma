<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Auth;

use App\Core\Auth\Middleware\SessaoTenant;
use Nata\Core\Configure;
use Nata\Http\Session;
use Nata\Utility\Hash;
use TestCase\DatabaseTestCase;

/**
 * Sessões ligadas à freguesia onde foram criadas, e cookie só do host.
 *
 * CONTORNO-NATAPHP-2 (docs/nataphp-bugs.md): usa uma sessão em memória, porque a
 * Session do core não arranca na linha de comandos (start() e id() chamam-se um
 * ao outro). Com o core corrigido, trocar pela Session real e acrescentar o teste
 * HTTP completo (pedido com cookie de sessão de outra freguesia).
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

        $sessao = self::_sessaoEmMemoria();
        $this->comTenant($valeExemplo, function () use ($sessao) {
            SessaoTenant::associar($sessao);
            $sessao->write('Auth.User', ['id' => 7, 'nome' => 'Funcionário de teste']);
        });
        $this->assertSame((int)$valeExemplo->id, $sessao->read(SessaoTenant::CHAVE));

        // Na própria freguesia, a sessão continua válida.
        $destruida = $this->comTenant($valeExemplo, fn () => SessaoTenant::verificar($sessao));
        $this->assertFalse($destruida);
        $this->assertNotNull($sessao->read('Auth.User'));

        // Noutra freguesia, é destruída: nada fica autenticado.
        $destruida = $this->comTenant($outra, fn () => SessaoTenant::verificar($sessao));
        $this->assertTrue($destruida);
        $this->assertNull($sessao->read('Auth.User'));
        $this->assertNull($sessao->read(SessaoTenant::CHAVE));
    }

/**
 * Uma sessão sem freguesia (anónima) não é tocada.
 *
 * @return void
 */
    public function testSessaoSemFreguesiaNaoETocada(): void {
        $tenant = $this->criarTenant('anonima');
        $sessao = self::_sessaoEmMemoria();
        $sessao->write('Preferencias.tema', 'claro');

        $this->assertFalse($this->comTenant($tenant, fn () => SessaoTenant::verificar($sessao)));
        $this->assertSame('claro', $sessao->read('Preferencias.tema'));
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

/**
 * Sessão em memória com a interface usada pela SessaoTenant.
 *
 * @return \Nata\Http\Session
 */
    private static function _sessaoEmMemoria(): Session {
        return new class extends Session {

/**
 * Dados da sessão.
 *
 * @var array
 */
            private array $_dados = [];

/**
 * Sem configuração nem arranque do PHP.
 */
            public function __construct() {}

/**
 * Lê um valor.
 *
 * @param string|null $name Caminho.
 * @return mixed
 */
            public function read($name = null) {
                return $name === null ? $this->_dados : Hash::get($this->_dados, $name);
            }

/**
 * Escreve um valor.
 *
 * @param string|array $name Caminho.
 * @param mixed $value Valor.
 * @param mixed $timeout Ignorado.
 * @return bool
 */
            public function write($name, $value = null, $timeout = null) {
                $this->_dados = Hash::insert($this->_dados, $name, $value);

                return true;
            }

/**
 * Destrói a sessão.
 *
 * @return void
 */
            public function destroy() {
                $this->_dados = [];
            }

/**
 * Novo id de sessão (nada a fazer em memória).
 *
 * @return void
 */
            public function renew() {}

        };
    }

}
