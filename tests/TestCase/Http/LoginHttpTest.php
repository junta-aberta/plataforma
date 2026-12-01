<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as Comando;
use App\Core\Auth\Ator;
use App\Core\Auth\Papeis;
use App\Core\Auth\SessaoUtilizador;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;
use TestCase\HttpRequests;
use TestCase\SessaoMemoria;

/**
 * Login pelas páginas: CSRF, gestão, logout, sessões entre freguesias e
 * separação do host da plataforma.
 */
class LoginHttpTest extends DatabaseTestCase {

    use HttpRequests;

/**
 * Palavra-passe das contas de teste.
 *
 * @var string
 */
    private const PALAVRA_PASSE = 'uma frase longa de teste';

/**
 * Freguesia do teste.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Freguesia com um funcionário e um fregues; sessão em memória.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->criarTenant('http-login', ['nome' => 'Freguesia de Login Teste']);
        $this->_conta('funcionario@exemplo.pt', Papeis::FUNCIONARIO);
        $this->_conta('fregues@exemplo.pt', Papeis::FREGUES);
        $this->_sessaoTeste = new SessaoMemoria();
    }

/**
 * Login com CSRF, acesso à gestão, logout.
 *
 * @return void
 */
    public function testLoginGestaoELogout(): void {
        $this->get('http-login.localhost', '/entrar');
        $this->assertSame(200, $this->_response->statusCode());
        $this->assertStringContainsString('autocomplete="current-password"', $this->corpo());
        $this->assertArrayHasKey('csrfToken', $this->_cookies);

        // Sem token CSRF: 403 (com a identidade da freguesia), sem login.
        $this->post('http-login.localhost', '/entrar', ['email' => 'funcionario@exemplo.pt', 'palavra_passe' => self::PALAVRA_PASSE], false);
        $this->assertSame(403, $this->_response->statusCode());
        $this->assertNull($this->_sessaoTeste->read(SessaoUtilizador::CHAVE_ID));

        // Palavra-passe errada: mensagem única.
        $this->post('http-login.localhost', '/entrar', ['email' => 'funcionario@exemplo.pt', 'palavra_passe' => 'errada errada errada']);
        $this->assertSame(200, $this->_response->statusCode());
        $this->assertStringContainsString('Não foi possível entrar.', $this->corpo());

        $this->post('http-login.localhost', '/entrar', ['email' => ' Funcionario@Exemplo.pt ', 'palavra_passe' => self::PALAVRA_PASSE]);
        $this->assertSame(303, $this->_response->statusCode());
        $this->assertStringEndsWith('/gestao', (string)$this->destino());

        $this->get('http-login.localhost', '/gestao');
        $this->assertSame(200, $this->_response->statusCode());
        $this->assertStringContainsString('Conta funcionario@exemplo.pt', $this->corpo());

        $this->get('http-login.localhost', '/sair');
        $this->assertSame(405, $this->_response->statusCode(), 'O logout só aceita POST.');

        $this->post('http-login.localhost', '/sair');
        $this->assertSame(303, $this->_response->statusCode());
        $this->get('http-login.localhost', '/gestao');
        $this->assertSame(303, $this->_response->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->destino());
    }

/**
 * Um fregues autenticado não entra na gestão (403).
 *
 * @return void
 */
    public function testFreguesNaoEntraNaGestao(): void {
        $this->get('http-login.localhost', '/entrar');
        $this->post('http-login.localhost', '/entrar', ['email' => 'fregues@exemplo.pt', 'palavra_passe' => self::PALAVRA_PASSE]);
        $this->assertSame(303, $this->_response->statusCode());

        $this->get('http-login.localhost', '/gestao');
        $this->assertSame(403, $this->_response->statusCode());
        $this->assertStringContainsString('Acesso negado', $this->corpo());
    }

/**
 * Uma sessão criada numa freguesia é destruída ao chegar a outra (com o cookie de sessão).
 *
 * @return void
 */
    public function testSessaoDeUmaFreguesiaNaoAutenticaNoutra(): void {
        $this->criarTenant('http-outra');
        $this->get('http-login.localhost', '/entrar');
        $this->post('http-login.localhost', '/entrar', ['email' => 'funcionario@exemplo.pt', 'palavra_passe' => self::PALAVRA_PASSE]);
        $this->assertNotNull($this->_sessaoTeste->read(SessaoUtilizador::CHAVE_ID));
        $this->_cookies['junta_aberta'] = 'id-da-sessao';

        $this->get('http-outra.localhost', '/gestao');

        $this->assertSame(303, $this->_response->statusCode());
        $this->assertNull($this->_sessaoTeste->read(SessaoUtilizador::CHAVE_ID), 'A sessão foi destruída.');
    }

/**
 * Rotas da plataforma só no host da plataforma; rotas das freguesias nunca lá.
 *
 * @return void
 */
    public function testHostDaPlataformaSeparado(): void {
        $this->get('admin.junta-aberta.test', '/plataforma/entrar');
        $this->assertSame(200, $this->_response->statusCode());
        $this->assertStringContainsString('Administração da plataforma', $this->corpo());
        $this->assertStringNotContainsString('Freguesia de Login Teste', $this->corpo());

        $this->get('admin.junta-aberta.test', '/');
        $this->assertSame(404, $this->_response->statusCode());
        $this->get('admin.junta-aberta.test', '/entrar');
        $this->assertSame(404, $this->_response->statusCode());

        $this->get('http-login.localhost', '/plataforma/entrar');
        $this->assertSame(404, $this->_response->statusCode());
        $this->assertStringContainsString('Freguesia de Login Teste', $this->corpo(), 'O 404 na freguesia mostra a sua identidade.');
    }

/**
 * Cria uma conta com palavra-passe e um papel.
 *
 * @param string $email Email.
 * @param string $papel Papel.
 * @return void
 */
    private function _conta(string $email, string $papel): void {
        $this->comTenant($this->_tenant, function () use ($email, $papel) {
            $conta = TableRegistry::get('Auth.Utilizadores')->save([
                'email' => $email,
                'nome' => 'Conta ' . $email,
                'password_hash' => password_hash(self::PALAVRA_PASSE, PASSWORD_DEFAULT),
                'ativo' => 1,
            ]);
            Papeis::atribuir((int)$conta->id, $papel, Ator::consola(new Comando()));
        });
    }

}
