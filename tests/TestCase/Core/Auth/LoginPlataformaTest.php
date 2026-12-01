<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Auth;

use App\Core\Auth\AutorizacaoGlobal;
use App\Core\Auth\LimiteTentativas;
use App\Core\Auth\Plataforma\LoginPlataforma;
use App\Core\Auth\Plataforma\Relogio;
use App\Core\Auth\Plataforma\Totp;
use App\Core\Auth\Segredos;
use App\Core\Tenancy\TenantContext;
use LogicException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;
use TestCase\SessaoMemoria;

/**
 * Login dos administradores da plataforma, com 2FA (TOTP) obrigatório.
 */
class LoginPlataformaTest extends DatabaseTestCase {

/**
 * Palavra-passe do administrador de teste.
 *
 * @var string
 */
    private const PALAVRA_PASSE = 'administrador de teste longo';

/**
 * Instante fixo dos testes (múltiplo de 30 s).
 *
 * @var int
 */
    private const INSTANTE = 1796140800;

/**
 * Primeiro login: configuração do 2FA obrigatória antes de qualquer acesso;
 * depois, códigos de recuperação e sessão autenticada.
 *
 * @return void
 */
    public function testPrimeiroLoginObrigaAConfigurarO2fa(): void {
        $this->_administrador();
        $sessao = new SessaoMemoria();
        $login = $this->_login(self::INSTANTE);

        $this->assertSame(LoginPlataforma::CONFIGURAR_2FA, $login->entrar(' Admin@Exemplo.pt', self::PALAVRA_PASSE, '203.0.113.9', $sessao));
        $this->assertGreaterThanOrEqual(1, $sessao->renovacoes);
        $this->assertNull($login->autenticado($sessao), 'Sem 2FA, não há acesso.');
        $this->_assertSemAutorizacaoGlobal($sessao, $login);

        $configuracao = $login->iniciarConfiguracao($sessao);
        $this->assertStringStartsWith('otpauth://totp/', $configuracao['uri']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $configuracao['qr']);

        $this->assertNull($login->confirmarConfiguracao('000000', '203.0.113.9', $sessao));
        $codigo = (new Totp(new Relogio(self::INSTANTE)))->codigoAtual($configuracao['segredo']);
        $recuperacao = $login->confirmarConfiguracao($codigo, '203.0.113.9', $sessao);

        $this->assertCount(10, $recuperacao);
        $this->assertNotNull($login->autenticado($sessao));
        $guardado = TableRegistry::get('Auth.AdministradoresPlataforma')->find()->first();
        $this->assertNotSame($configuracao['segredo'], $guardado->totp_segredo, 'O segredo fica cifrado.');
        $this->assertSame($configuracao['segredo'], Segredos::decifrar($guardado->totp_segredo));
        $this->assertStringNotContainsString($recuperacao[0], (string)$guardado->codigos_recuperacao, 'Os códigos de recuperação ficam em hash.');
    }

/**
 * Logins seguintes: palavra-passe e depois código TOTP; o mesmo código não é
 * aceite duas vezes; só então há AutorizacaoGlobal, auditada como administrador.
 *
 * @return void
 */
    public function testCodigoTotpEAutorizacaoGlobal(): void {
        $administrador = $this->_administrador(true);
        $codigo = (new Totp(new Relogio(self::INSTANTE)))->codigoAtual($this->_segredo());

        $sessao = new SessaoMemoria();
        $login = $this->_login(self::INSTANTE);
        $this->assertSame(LoginPlataforma::PENDENTE_2FA, $login->entrar('admin@exemplo.pt', self::PALAVRA_PASSE, '203.0.113.9', $sessao));
        $this->_assertSemAutorizacaoGlobal($sessao, $login);
        $this->assertTrue($login->verificarCodigo($codigo, '203.0.113.9', $sessao));

        $autorizacao = AutorizacaoGlobal::paraAdministrador($sessao, $login);
        $this->assertSame(AutorizacaoGlobal::ADMINISTRADOR, $autorizacao->tipo);
        TenantContext::semScoping($autorizacao, 'Teste de administração', fn () => null);
        $this->assertSame((string)$administrador->id, self::_ligacao()->fetchOne("SELECT origem_id FROM audit_log WHERE acao = 'tenancy.sem_scoping'"));

        // O mesmo código, noutra sessão, no mesmo passo: recusado.
        $outraSessao = new SessaoMemoria();
        $login->entrar('admin@exemplo.pt', self::PALAVRA_PASSE, '203.0.113.9', $outraSessao);
        $this->assertFalse($login->verificarCodigo($codigo, '203.0.113.9', $outraSessao));
        // O código do passo seguinte: aceite.
        $seguinte = $this->_login(self::INSTANTE + 30);
        $codigoSeguinte = (new Totp(new Relogio(self::INSTANTE + 30)))->codigoAtual($this->_segredo());
        $this->assertTrue($seguinte->verificarCodigo($codigoSeguinte, '203.0.113.9', $outraSessao));
    }

/**
 * Um código de recuperação serve uma única vez.
 *
 * @return void
 */
    public function testCodigoDeRecuperacaoServeUmaVez(): void {
        $this->_administrador(true, ['abcd-ef01-2345']);
        $login = $this->_login(self::INSTANTE);

        $sessao = new SessaoMemoria();
        $login->entrar('admin@exemplo.pt', self::PALAVRA_PASSE, '203.0.113.9', $sessao);
        $this->assertTrue($login->verificarCodigo(' ABCD-EF01-2345 ', '203.0.113.9', $sessao));

        $outra = new SessaoMemoria();
        $login->entrar('admin@exemplo.pt', self::PALAVRA_PASSE, '203.0.113.9', $outra);
        $this->assertFalse($login->verificarCodigo('abcd-ef01-2345', '203.0.113.9', $outra));
    }

/**
 * Ao fim de 5 códigos errados, o passo termina (volta ao início), com auditoria.
 *
 * @return void
 */
    public function testTentativasDe2faLimitadas(): void {
        $this->_administrador(true);
        $login = $this->_login(self::INSTANTE);
        $sessao = new SessaoMemoria();
        $login->entrar('admin@exemplo.pt', self::PALAVRA_PASSE, '203.0.113.9', $sessao);

        for ($tentativa = 1; $tentativa <= 5; $tentativa++) {
            $this->assertFalse($login->verificarCodigo('111111', '203.0.113.9', $sessao));
        }

        $this->assertNull($login->emPasso($sessao, LoginPlataforma::PENDENTE_2FA));
        $codigo = (new Totp(new Relogio(self::INSTANTE)))->codigoAtual($this->_segredo());
        $this->assertFalse($login->verificarCodigo($codigo, '203.0.113.9', $sessao), 'Depois do limite, nem o código certo serve.');
        $this->assertSame(5, (int)self::_ligacao()->fetchOne("SELECT COUNT(*) FROM audit_log WHERE acao = 'auth.2fa_falhado'"));
    }

/**
 * Palavra-passe errada: mesma resposta que um email sem conta, e auditoria só com HMAC.
 *
 * @return void
 */
    public function testPalavraPasseErrada(): void {
        $this->_administrador(true);
        $login = $this->_login(self::INSTANTE);

        $this->assertNull($login->entrar('admin@exemplo.pt', 'errada errada errada', '203.0.113.9', new SessaoMemoria()));
        $this->assertNull($login->entrar('ninguem@exemplo.pt', 'errada errada errada', '203.0.113.9', new SessaoMemoria()));
        foreach (self::_ligacao()->fetchAllAssociative("SELECT * FROM audit_log WHERE acao = 'auth.login_falhado'") as $linha) {
            $this->assertNull($linha['tenant_id']);
            $this->assertStringNotContainsString('exemplo.pt', json_encode($linha));
        }
    }

/**
 * Confirma que a sessão ainda não dá uma autorização global.
 *
 * @param \TestCase\SessaoMemoria $sessao Sessão.
 * @param \App\Core\Auth\Plataforma\LoginPlataforma $login Serviço.
 * @return void
 */
    private function _assertSemAutorizacaoGlobal(SessaoMemoria $sessao, LoginPlataforma $login): void {
        try {
            AutorizacaoGlobal::paraAdministrador($sessao, $login);
            $this->fail('Sem 2FA não pode haver autorização global.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('2FA', $exception->getMessage());
        }
    }

/**
 * Cria o administrador de teste.
 *
 * @param bool $com2fa Se já tem o 2FA configurado.
 * @param array<int, string> $codigosRecuperacao Códigos de recuperação em claro.
 * @return \Nata\ORM\Entity
 */
    private function _administrador(bool $com2fa = false, array $codigosRecuperacao = []): Entity {
        $dados = [
            'email' => 'admin@exemplo.pt',
            'nome' => 'Administrador de teste',
            'password_hash' => password_hash(self::PALAVRA_PASSE, PASSWORD_DEFAULT),
            'ativo' => 1,
        ];
        if ($com2fa) {
            $dados['totp_segredo'] = Segredos::cifrar($this->_segredo());
            $dados['totp_confirmado_em'] = '2026-11-01 00:00:00';
            $dados['codigos_recuperacao'] = array_map(fn ($codigo) => hash('sha256', $codigo), $codigosRecuperacao);
        }

        return TableRegistry::get('Auth.AdministradoresPlataforma')->save($dados);
    }

/**
 * Segredo TOTP fixo dos testes.
 *
 * @return string
 */
    private function _segredo(): string {
        return 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
    }

/**
 * Serviço de login com relógio fixo.
 *
 * @param int $instante Timestamp.
 * @return \App\Core\Auth\Plataforma\LoginPlataforma
 */
    private function _login(int $instante): LoginPlataforma {
        return new LoginPlataforma(new LimiteTentativas(), new Totp(new Relogio($instante)));
    }

}
