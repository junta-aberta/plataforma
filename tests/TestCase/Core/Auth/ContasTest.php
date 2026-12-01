<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Auth;

use App\Command\App as Comando;
use App\Core\Audit\RegistoAuditoria;
use App\Core\Auth\Ator;
use App\Core\Auth\DefinicaoPalavraPasse;
use App\Core\Auth\Papeis;
use App\Core\Auth\Permissoes;
use App\Core\Auth\ServicoLogin;
use App\Core\Tenancy\Model\Entity\Tenant;
use InvalidArgumentException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;
use TestCase\SessaoMemoria;

/**
 * Papéis, permissões por módulo, links para definir a palavra-passe e prazo de
 * conservação da auditoria.
 */
class ContasTest extends DatabaseTestCase {

/**
 * Freguesia do teste.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Cria a freguesia.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->criarTenant('contas');
    }

/**
 * Atribuir e retirar papéis fica auditado, com quem o fez.
 *
 * @return void
 */
    public function testAlteracoesDePapeisSaoAuditadas(): void {
        $conta = $this->_conta('papeis@exemplo.pt');
        $administrador = $this->_conta('admin@exemplo.pt');

        $this->comTenant($this->_tenant, function () use ($conta, $administrador) {
            Papeis::atribuir((int)$conta->id, Papeis::FUNCIONARIO, Ator::utilizador($administrador));
            Papeis::atribuir((int)$conta->id, Papeis::FUNCIONARIO, Ator::utilizador($administrador));
            $this->assertSame([Papeis::FUNCIONARIO], Papeis::doUtilizador((int)$conta->id));
            Papeis::retirar((int)$conta->id, Papeis::FUNCIONARIO, Ator::utilizador($administrador));
            $this->assertSame([], Papeis::doUtilizador((int)$conta->id));
        });

        $eventos = self::_ligacao()->fetchAllAssociative("SELECT acao, origem_tipo, origem_id, detalhes FROM audit_log WHERE acao LIKE 'auth.papel_%' ORDER BY id");
        $this->assertSame(['auth.papel_atribuido', 'auth.papel_retirado'], array_column($eventos, 'acao'), 'Atribuir um papel que já tem não gera evento.');
        $this->assertSame((string)$administrador->id, $eventos[0]['origem_id']);
        $this->assertSame('utilizador', $eventos[0]['origem_tipo']);
        $this->assertEquals(['utilizador_id' => (int)$conta->id, 'papel' => 'funcionario'], json_decode($eventos[0]['detalhes'], true));

        $this->expectException(InvalidArgumentException::class);
        $this->comTenant($this->_tenant, fn () => Papeis::atribuir((int)$conta->id, 'superutilizador', Ator::anonimo()));
    }

/**
 * Ser funcionário não basta para dados sensíveis (ex. ação social): é preciso a
 * permissão do módulo, e conceder/revogar fica auditado.
 *
 * @return void
 */
    public function testPapelNaoBastaParaDadosSensiveis(): void {
        $funcionario = $this->_conta('funcionario@exemplo.pt');
        $ator = Ator::consola(new Comando());

        $this->comTenant($this->_tenant, function () use ($funcionario, $ator) {
            Papeis::atribuir((int)$funcionario->id, Papeis::FUNCIONARIO, $ator);
            Papeis::atribuir((int)$funcionario->id, Papeis::EXECUTIVO, $ator);
            $this->assertFalse(Permissoes::tem((int)$funcionario->id, 'acao_social', 'ver'));

            Permissoes::conceder((int)$funcionario->id, 'acao_social', 'ver', $ator);
            $this->assertTrue(Permissoes::tem((int)$funcionario->id, 'acao_social', 'ver'));
            $this->assertFalse(Permissoes::tem((int)$funcionario->id, 'acao_social', 'editar'));

            Permissoes::revogar((int)$funcionario->id, 'acao_social', 'ver', $ator);
            $this->assertFalse(Permissoes::tem((int)$funcionario->id, 'acao_social', 'ver'));
        });

        $this->assertSame(
            ['auth.permissao_concedida', 'auth.permissao_revogada'],
            self::_ligacao()->fetchFirstColumn("SELECT acao FROM audit_log WHERE acao LIKE 'auth.permissao_%' ORDER BY id")
        );
    }

/**
 * Uma permissão de uma freguesia não vale noutra.
 *
 * @return void
 */
    public function testPermissoesSaoPorFreguesia(): void {
        $conta = $this->_conta('perm@exemplo.pt');
        $this->comTenant($this->_tenant, fn () => Permissoes::conceder((int)$conta->id, 'acao_social', 'ver', Ator::anonimo()));
        $outra = $this->criarTenant('outra-contas');

        $this->assertFalse($this->comTenant($outra, fn () => Permissoes::tem((int)$conta->id, 'acao_social', 'ver')));
    }

/**
 * Link para definir a palavra-passe: de uso único, com validade, com a política
 * aplicada; depois disso a conta entra.
 *
 * @return void
 */
    public function testLinkParaDefinirAPalavraPasse(): void {
        $conta = $this->_conta('nova@exemplo.pt');
        $token = $this->comTenant($this->_tenant, fn () => DefinicaoPalavraPasse::criarToken((int)$conta->id, Ator::consola(new Comando())));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $token);
        $this->assertNotSame($token, self::_ligacao()->fetchOne('SELECT token_hash FROM tokens_conta'), 'Só o hash fica guardado.');

        $this->comTenant($this->_tenant, function () use ($token) {
            $this->assertStringContainsString('12 caracteres', (string)DefinicaoPalavraPasse::definir($token, 'curta', '203.0.113.9'));
            $this->assertStringContainsString('fácil', (string)DefinicaoPalavraPasse::definir($token, 'aaaaaaaaaaaaaa', '203.0.113.9'));
            $this->assertStringContainsString('email', (string)DefinicaoPalavraPasse::definir($token, 'nova@exemplo.pt-2026', '203.0.113.9'));
            $this->assertNull(DefinicaoPalavraPasse::definir($token, 'uma frase longa e minha', '203.0.113.9'));
            $this->assertStringContainsString('já não é válido', (string)DefinicaoPalavraPasse::definir($token, 'outra frase longa e minha', '203.0.113.9'), 'Uso único.');
        });

        $entrou = $this->comTenant($this->_tenant, fn () => (new ServicoLogin())->entrar('nova@exemplo.pt', 'uma frase longa e minha', '203.0.113.9', new SessaoMemoria()));
        $this->assertNotNull($entrou);

        // Noutra freguesia o mesmo token não serve.
        $outroToken = $this->comTenant($this->_tenant, fn () => DefinicaoPalavraPasse::criarToken((int)$conta->id, Ator::anonimo()));
        $outra = $this->criarTenant('outra-token');
        $this->assertNull($this->comTenant($outra, fn () => DefinicaoPalavraPasse::utilizadorDoToken($outroToken)));

        // Expirado não serve.
        self::_ligacao()->executeStatement("UPDATE tokens_conta SET expira_em = '2000-01-01 00:00:00'");
        $this->assertNull($this->comTenant($this->_tenant, fn () => DefinicaoPalavraPasse::utilizadorDoToken($outroToken)));
    }

/**
 * Prazo de conservação: as falhas de login e de 2FA com mais de 90 dias são
 * apagadas; as recentes e as outras ações ficam.
 *
 * @return void
 */
    public function testConservacaoDasFalhasDeLogin(): void {
        $agora = time();
        $antiga = gmdate('Y-m-d H:i:s', $agora - 91 * 86400);
        $recente = gmdate('Y-m-d H:i:s', $agora - 89 * 86400);
        foreach ([['auth.login_falhado', $antiga], ['auth.login_falhado', $recente], ['auth.2fa_falhado', $antiga], ['auth.login', $antiga], ['tenancy.sem_scoping', $antiga]] as [$acao, $data]) {
            self::_ligacao()->insert('audit_log', ['acao' => $acao, 'origem_tipo' => 'anonimo', 'origem_id' => '', 'motivo' => 'teste', 'created' => $data]);
        }

        $apagadas = RegistoAuditoria::aplicarConservacao($agora);

        $this->assertSame(['auth.login_falhado' => 1, 'auth.2fa_falhado' => 1], $apagadas);
        $this->assertEqualsCanonicalizing(
            ['auth.login_falhado', 'auth.login', 'tenancy.sem_scoping'],
            self::_ligacao()->fetchFirstColumn('SELECT acao FROM audit_log')
        );
    }

/**
 * Cria uma conta (com palavra-passe desconhecida) na freguesia do teste.
 *
 * @param string $email Email.
 * @return \Nata\ORM\Entity
 */
    private function _conta(string $email): Entity {
        return $this->comTenant($this->_tenant, fn () => TableRegistry::get('Auth.Utilizadores')->save([
            'email' => $email,
            'nome' => 'Conta de teste',
            'ativo' => 1,
        ]));
    }

}
