<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Auth;

use App\Command\App as Comando;
use App\Core\Auth\Ator;
use App\Core\Auth\ContaDuplicadaException;
use App\Core\Auth\Email;
use App\Core\Auth\Papeis;
use App\Core\Auth\Segredos;
use App\Core\Auth\ServicoLogin;
use App\Core\Auth\SessaoUtilizador;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;
use TestCase\SessaoMemoria;

/**
 * Login das freguesias: emails normalizados, contas sem palavra-passe, força
 * bruta, não revelar contas, sessões e auditoria.
 */
class LoginTest extends DatabaseTestCase {

/**
 * Palavra-passe das contas de teste.
 *
 * @var string
 */
    private const PALAVRA_PASSE = 'cavalo bateria agrafo correto';

/**
 * Freguesia do teste.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Freguesia com uma conta de funcionário.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->criarTenant('login');
    }

/**
 * O mesmo email com maiúsculas ou espaços diferentes é o mesmo email.
 *
 * @return void
 */
    public function testEmailComMaiusculasEEspacosEOMesmo(): void {
        $this->_criarConta('ana.silva@exemplo.pt');

        foreach (['ana.silva@exemplo.pt', '  Ana.Silva@Exemplo.PT ', 'ANA.SILVA@EXEMPLO.PT'] as $email) {
            $utilizador = $this->_entrar($email, self::PALAVRA_PASSE, new SessaoMemoria());
            $this->assertNotNull($utilizador, $email);
        }

        $this->assertSame('ana.silva@exemplo.pt', Email::normalizar(" \tAna.Silva@EXEMPLO.pt\n"));

        // Criar outra conta com o mesmo email (escrito de outra forma) é recusado, e a conta existente fica intacta.
        $this->expectException(ContaDuplicadaException::class);
        $this->_criarConta(' ANA.SILVA@exemplo.pt', 'outra palavra-passe longa');
    }

/**
 * Uma conta sem palavra-passe definida nunca entra, com nenhuma palavra-passe.
 *
 * @return void
 */
    public function testContaSemPalavraPasseNuncaEntra(): void {
        $this->_criarConta('sem.palavra@exemplo.pt', null);

        foreach (['', ' ', 'qualquer coisa', ServicoLogin::HASH_FICTICIO] as $palavraPasse) {
            $this->assertNull($this->_entrar('sem.palavra@exemplo.pt', $palavraPasse, new SessaoMemoria()), var_export($palavraPasse, true));
        }
        $this->assertSame(['sem_palavra_passe'], array_unique(array_column($this->_falhas(), 'motivo')));
    }

/**
 * As falhas não revelam se o email tem conta: mesmo resultado, mesma auditoria
 * pública (só o HMAC do email) e tempo semelhante.
 *
 * @return void
 */
    public function testFalhasNaoRevelamSeHaConta(): void {
        $this->_criarConta('existe@exemplo.pt');

        $tempoComConta = $this->_tempoMinimo(fn () => $this->assertNull($this->_entrar('existe@exemplo.pt', 'errada errada errada', new SessaoMemoria())));
        $tempoSemConta = $this->_tempoMinimo(fn () => $this->assertNull($this->_entrar('nao.existe@exemplo.pt', 'errada errada errada', new SessaoMemoria())));

        // Ambos verificam um hash bcrypt: os tempos são da mesma ordem.
        $razao = $tempoComConta / max($tempoSemConta, 0.000001);
        $this->assertGreaterThan(0.5, $razao, sprintf('com conta %.4fs, sem conta %.4fs', $tempoComConta, $tempoSemConta));
        $this->assertLessThan(2.0, $razao, sprintf('com conta %.4fs, sem conta %.4fs', $tempoComConta, $tempoSemConta));

        $linhas = self::_ligacao()->fetchAllAssociative("SELECT * FROM audit_log WHERE acao = 'auth.login_falhado'");
        $this->assertCount(6, $linhas);
        foreach ($linhas as $linha) {
            $this->assertStringNotContainsString('exemplo.pt', json_encode($linha), 'Nenhum email em claro no audit_log.');
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', json_decode($linha['detalhes'], true)['email_hmac']);
            $this->assertSame('anonimo', $linha['origem_tipo']);
            $this->assertSame('203.0.113.9', $linha['ip']);
        }
        $this->assertSame(Segredos::hmac('existe@exemplo.pt'), json_decode($linhas[0]['detalhes'], true)['email_hmac']);
    }

/**
 * Login com sucesso: id de sessão renovado, sessão ligada à freguesia e auditoria.
 *
 * @return void
 */
    public function testLoginRenovaASessaoEFicaAuditado(): void {
        $conta = $this->_criarConta('funcionario@exemplo.pt');
        $sessao = new SessaoMemoria();
        $sessao->write('Antes.do.login', 'x');

        $utilizador = $this->_entrar('funcionario@exemplo.pt', self::PALAVRA_PASSE, $sessao);

        $this->assertSame((int)$conta->id, (int)$utilizador->id);
        $this->assertGreaterThanOrEqual(1, $sessao->renovacoes, 'O id da sessão tem de mudar no login (NATAPHP-6).');
        $this->assertSame((int)$this->_tenant->id, $sessao->read('Tenancy.tenant_id'));
        $this->assertSame((int)$conta->id, $sessao->read(SessaoUtilizador::CHAVE_ID));
        $this->assertSame((int)$conta->id, (int)$this->comTenant($this->_tenant, fn () => SessaoUtilizador::atual($sessao)->id));

        $login = self::_ligacao()->fetchAssociative("SELECT * FROM audit_log WHERE acao = 'auth.login'");
        $this->assertSame('utilizador', $login['origem_tipo']);
        $this->assertSame((string)$conta->id, $login['origem_id']);
        $this->assertSame((int)$this->_tenant->id, (int)$login['tenant_id']);
    }

/**
 * Logout: auditado, sessão destruída e id renovado.
 *
 * @return void
 */
    public function testLogoutFicaAuditado(): void {
        $conta = $this->_criarConta('sai@exemplo.pt');
        $sessao = new SessaoMemoria();
        $this->_entrar('sai@exemplo.pt', self::PALAVRA_PASSE, $sessao);
        $renovacoesAntes = $sessao->renovacoes;

        $this->comTenant($this->_tenant, fn () => (new ServicoLogin())->sair($sessao, '203.0.113.9'));

        $this->assertNull($sessao->read(SessaoUtilizador::CHAVE_ID));
        $this->assertGreaterThan($renovacoesAntes, $sessao->renovacoes);
        $this->assertSame((string)$conta->id, self::_ligacao()->fetchOne("SELECT origem_id FROM audit_log WHERE acao = 'auth.logout'"));
    }

/**
 * 5 falhas no mesmo email bloqueiam esse email (mesmo com a palavra-passe certa);
 * outro email no mesmo IP continua a entrar.
 *
 * @return void
 */
    public function testForcaBrutaNumEmailBloqueiaOEmail(): void {
        $this->_criarConta('alvo@exemplo.pt');
        $this->_criarConta('colega@exemplo.pt');

        for ($tentativa = 0; $tentativa < 5; $tentativa++) {
            $this->assertNull($this->_entrar('alvo@exemplo.pt', 'tentativa ' . $tentativa . ' errada', new SessaoMemoria()));
        }

        $this->assertNull($this->_entrar(' ALVO@exemplo.pt', self::PALAVRA_PASSE, new SessaoMemoria()), 'Bloqueado, mesmo com a palavra-passe certa.');
        $falhas = $this->_falhas();
        $this->assertSame('bloqueado', end($falhas)['motivo']);
        $this->assertNotNull($this->_entrar('colega@exemplo.pt', self::PALAVRA_PASSE, new SessaoMemoria()), 'Outro email no mesmo IP entra.');
    }

/**
 * O limite por IP só conta falhas: muitas pessoas a entrar com sucesso a partir
 * do mesmo IP (a rede da junta) nunca são bloqueadas. As falhas, essas, contam.
 *
 * @return void
 */
    public function testLimitePorIpSoContaFalhas(): void {
        $emails = [];
        for ($i = 1; $i <= 6; $i++) {
            $emails[] = $this->_criarConta('pessoa' . $i . '@exemplo.pt')->email;
        }

        // 60 logins com sucesso a partir do mesmo IP (3× o limite de 20).
        for ($volta = 0; $volta < 10; $volta++) {
            foreach ($emails as $email) {
                $this->assertNotNull($this->_entrar($email, self::PALAVRA_PASSE, new SessaoMemoria(), '198.51.100.1'), $email . ' na volta ' . $volta);
            }
        }

        // 20 falhas (emails diferentes, 4 por email, abaixo do limite por email) a partir desse IP…
        for ($falha = 0; $falha < 20; $falha++) {
            $this->assertNull($this->_entrar('desconhecido' . ($falha % 5) . '@exemplo.pt', 'errada errada errada', new SessaoMemoria(), '198.51.100.1'));
        }
        // …bloqueiam esse IP, mas não os outros.
        $this->assertNull($this->_entrar($emails[0], self::PALAVRA_PASSE, new SessaoMemoria(), '198.51.100.1'));
        $this->assertNotNull($this->_entrar($emails[0], self::PALAVRA_PASSE, new SessaoMemoria(), '198.51.100.2'));
    }

/**
 * As credenciais de uma freguesia não servem noutra (contas por freguesia).
 *
 * @return void
 */
    public function testContaDeOutraFreguesiaNaoEntra(): void {
        $this->_criarConta('ana@exemplo.pt');
        $outra = $this->criarTenant('outra-login');

        $sessao = new SessaoMemoria();
        $resultado = $this->comTenant($outra, fn () => (new ServicoLogin())->entrar('ana@exemplo.pt', self::PALAVRA_PASSE, '203.0.113.9', $sessao));

        $this->assertNull($resultado);
    }

/**
 * A sessão expira por inatividade e por duração máxima; uma conta desativada
 * perde a sessão no pedido seguinte.
 *
 * @return void
 */
    public function testSessaoExpiraEContaDesativada(): void {
        $conta = $this->_criarConta('expira@exemplo.pt');

        $inativa = new SessaoMemoria();
        $this->_entrar('expira@exemplo.pt', self::PALAVRA_PASSE, $inativa);
        $inativa->write(SessaoUtilizador::CHAVE_ATIVIDADE, time() - 2 * 3600 - 1);
        $this->assertNull($this->comTenant($this->_tenant, fn () => SessaoUtilizador::atual($inativa)));

        $antiga = new SessaoMemoria();
        $this->_entrar('expira@exemplo.pt', self::PALAVRA_PASSE, $antiga);
        $antiga->write(SessaoUtilizador::CHAVE_INICIO, time() - 12 * 3600 - 1);
        $this->assertNull($this->comTenant($this->_tenant, fn () => SessaoUtilizador::atual($antiga)));

        $ativa = new SessaoMemoria();
        $this->_entrar('expira@exemplo.pt', self::PALAVRA_PASSE, $ativa);
        $this->comTenant($this->_tenant, fn () => TableRegistry::get('Auth.Utilizadores')->updateAll(['ativo' => 0], ['id' => $conta->id]));
        $this->assertNull($this->comTenant($this->_tenant, fn () => SessaoUtilizador::atual($ativa)));
    }

/**
 * Cria uma conta na freguesia do teste, com o papel funcionario.
 *
 * @param string $email Email.
 * @param string|null $palavraPasse Palavra-passe (null: sem palavra-passe).
 * @return \Nata\ORM\Entity
 */
    private function _criarConta(string $email, ?string $palavraPasse = self::PALAVRA_PASSE): Entity {
        return $this->comTenant($this->_tenant, function () use ($email, $palavraPasse) {
            $conta = TableRegistry::get('Auth.Utilizadores')->save([
                'email' => $email,
                'nome' => 'Conta de teste',
                'password_hash' => $palavraPasse === null ? null : password_hash($palavraPasse, PASSWORD_DEFAULT),
                'ativo' => 1,
            ]);
            Papeis::atribuir((int)$conta->id, Papeis::FUNCIONARIO, Ator::consola(new Comando()));

            return $conta;
        });
    }

/**
 * Tenta entrar na freguesia do teste.
 *
 * @param string $email Email.
 * @param string $palavraPasse Palavra-passe.
 * @param \TestCase\SessaoMemoria $sessao Sessão.
 * @param string $ip IP.
 * @return \Nata\ORM\Entity|null
 */
    private function _entrar(string $email, string $palavraPasse, SessaoMemoria $sessao, string $ip = '203.0.113.9'): ?Entity {
        return $this->comTenant($this->_tenant, fn () => (new ServicoLogin())->entrar($email, $palavraPasse, $ip, $sessao));
    }

/**
 * Detalhes das falhas de login registadas.
 *
 * @return array<int, array>
 */
    private function _falhas(): array {
        $detalhes = self::_ligacao()->fetchFirstColumn("SELECT detalhes FROM audit_log WHERE acao = 'auth.login_falhado' ORDER BY id");

        return array_map(fn ($json) => json_decode($json, true), $detalhes);
    }

/**
 * Menor tempo de 3 execuções.
 *
 * @param callable $operacao Operação.
 * @return float Segundos.
 */
    private function _tempoMinimo(callable $operacao): float {
        $tempos = [];
        for ($i = 0; $i < 3; $i++) {
            $inicio = hrtime(true);
            $operacao();
            $tempos[] = (hrtime(true) - $inicio) / 1e9;
        }

        return min($tempos);
    }

}
