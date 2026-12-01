<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Plataforma;

use App\Core\Audit\RegistoAuditoria;
use App\Core\Auth\Ator;
use App\Core\Auth\Email;
use App\Core\Auth\LimiteTentativas;
use App\Core\Auth\Segredos;
use App\Core\Auth\ServicoLogin;
use Nata\Core\Configure;
use Nata\Http\Session;
use Nata\I18n\Time;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Login dos administradores da plataforma (host dedicado), com 2FA obrigatório.
 *
 * 1. Email e palavra-passe, com as mesmas proteções do login das freguesias
 *    (tempo igual com e sem conta, limite de falhas por email e por IP).
 * 2. Código TOTP (ou código de recuperação), num passo com validade e número de
 *    tentativas limitados. Sem 2FA configurado, a configuração é obrigatória antes
 *    de qualquer acesso.
 * Só depois a sessão fica autenticada e pode emitir uma AutorizacaoGlobal.
 */
class LoginPlataforma {

/**
 * Palavra-passe aceite, à espera do código 2FA.
 *
 * @var string
 */
    public const PENDENTE_2FA = 'pendente_2fa';

/**
 * Palavra-passe aceite, 2FA por configurar.
 *
 * @var string
 */
    public const CONFIGURAR_2FA = 'configurar_2fa';

/**
 * Sessão autenticada (palavra-passe e 2FA).
 *
 * @var string
 */
    public const AUTENTICADO = 'autenticado';

/**
 * Número de códigos de recuperação.
 *
 * @var int
 */
    public const CODIGOS_RECUPERACAO = 10;

/**
 * Limite de tentativas.
 *
 * @var \App\Core\Auth\LimiteTentativas
 */
    private LimiteTentativas $_limite;

/**
 * TOTP.
 *
 * @var \App\Core\Auth\Plataforma\Totp
 */
    private Totp $_totp;

/**
 * Constrói o serviço.
 *
 * @param \App\Core\Auth\LimiteTentativas|null $limite Limite de tentativas.
 * @param \App\Core\Auth\Plataforma\Totp|null $totp TOTP.
 */
    public function __construct(?LimiteTentativas $limite = null, ?Totp $totp = null) {
        $this->_limite = $limite ?? new LimiteTentativas();
        $this->_totp = $totp ?? new Totp();
    }

/**
 * Primeiro passo: email e palavra-passe.
 *
 * O id da sessão é renovado aqui (proteção contra fixação de sessão).
 *
 * @param string $email Email tal como foi escrito.
 * @param string $palavraPasse Palavra-passe.
 * @param string $ip IP do pedido.
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @return string|null Próximo passo (PENDENTE_2FA ou CONFIGURAR_2FA), ou null (falha).
 */
    public function entrar(string $email, string $palavraPasse, string $ip, Session $sessao): ?string {
        $emailHmac = Segredos::hmac(Email::normalizar($email));
        $bloqueado = $this->_limite->bloqueado('plataforma', $emailHmac, $ip);
        $administrador = $bloqueado ? null : TableRegistry::get('Auth.AdministradoresPlataforma')->ativoPorEmail($email);
        $hash = $administrador?->password_hash;
        $hashValido = is_string($hash) && $hash !== '';
        $correta = password_verify($palavraPasse, $hashValido ? $hash : ServicoLogin::HASH_FICTICIO);

        if ($bloqueado || !$hashValido || !$correta) {
            if (!$bloqueado) {
                $this->_limite->registarFalha('plataforma', $emailHmac, $ip);
            }
            RegistoAuditoria::evento('auth.login_falhado', Ator::anonimo(), null, 'Falha de login na plataforma', [
                'email_hmac' => $emailHmac,
                'motivo' => $bloqueado ? 'bloqueado' : ($administrador === null ? 'sem_conta' : 'palavra_passe_errada'),
                'area' => 'plataforma',
            ], $ip, false);

            return null;
        }

        $this->_limite->limparEmail('plataforma', $emailHmac);
        $estado = empty($administrador->totp_confirmado_em) ? self::CONFIGURAR_2FA : self::PENDENTE_2FA;
        $sessao->destroy();
        $sessao->renew();
        $sessao->write('Plataforma.administrador_id', (int)$administrador->id);
        $sessao->write('Plataforma.estado', $estado);
        $sessao->write('Plataforma.pendente_ate', time() + (int)Configure::read('Login.pendente2faSegundos'));
        $sessao->write('Plataforma.tentativas_2fa', 0);

        return $estado;
    }

/**
 * Administrador com a palavra-passe aceite e o passo 2FA em curso (não expirado).
 *
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @param string $estado PENDENTE_2FA ou CONFIGURAR_2FA.
 * @return \Nata\ORM\Entity|null
 */
    public function emPasso(Session $sessao, string $estado): ?Entity {
        if ($sessao->read('Plataforma.estado') !== $estado || (int)$sessao->read('Plataforma.pendente_ate') < time()) {
            return null;
        }

        return TableRegistry::get('Auth.AdministradoresPlataforma')->ativoPorId((int)$sessao->read('Plataforma.administrador_id'));
    }

/**
 * Segundo passo: código TOTP ou código de recuperação.
 *
 * @param string $codigo Código escrito.
 * @param string $ip IP do pedido.
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @return bool Se a sessão ficou autenticada.
 */
    public function verificarCodigo(string $codigo, string $ip, Session $sessao): bool {
        $administrador = $this->emPasso($sessao, self::PENDENTE_2FA);
        if ($administrador === null) {
            return false;
        }

        $segredo = Segredos::decifrar((string)$administrador->totp_segredo);
        $passo = $this->_totp->passoValido($segredo, $codigo);
        $metodo = 'totp';
        $alteracoes = [];
        if ($passo !== null && $passo > (int)$administrador->totp_ultimo_passo) {
            $alteracoes['totp_ultimo_passo'] = $passo;
        } else {
            $restantes = $this->_semCodigoRecuperacao($administrador, $codigo);
            if ($restantes === null) {
                return $this->_falha2fa($administrador, $ip, $sessao);
            }
            $alteracoes['codigos_recuperacao'] = $restantes;
            $metodo = 'recuperacao';
        }

        $this->_autenticar($administrador, $alteracoes, $sessao, $ip, ['metodo' => $metodo]);

        return true;
    }

/**
 * Início da configuração do 2FA: segredo novo (guardado cifrado na sessão até ser confirmado).
 *
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @return array{segredo: string, uri: string, qr: string}|null Null fora do passo de configuração.
 */
    public function iniciarConfiguracao(Session $sessao): ?array {
        $administrador = $this->emPasso($sessao, self::CONFIGURAR_2FA);
        if ($administrador === null) {
            return null;
        }

        $cifrado = $sessao->read('Plataforma.segredo_novo');
        $segredo = is_string($cifrado) ? Segredos::decifrar($cifrado) : $this->_totp->novoSegredo();
        $sessao->write('Plataforma.segredo_novo', Segredos::cifrar($segredo));
        $uri = $this->_totp->uri($segredo, (string)$administrador->email);

        return ['segredo' => $segredo, 'uri' => $uri, 'qr' => $this->_totp->qr($uri)];
    }

/**
 * Confirma a configuração do 2FA com um código do novo segredo.
 *
 * @param string $codigo Código escrito.
 * @param string $ip IP do pedido.
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @return array<int, string>|null Códigos de recuperação (mostrados uma vez), ou null.
 */
    public function confirmarConfiguracao(string $codigo, string $ip, Session $sessao): ?array {
        $administrador = $this->emPasso($sessao, self::CONFIGURAR_2FA);
        $cifrado = $sessao->read('Plataforma.segredo_novo');
        if ($administrador === null || !is_string($cifrado)) {
            return null;
        }

        $segredo = Segredos::decifrar($cifrado);
        $passo = $this->_totp->passoValido($segredo, $codigo);
        if ($passo === null) {
            $this->_falha2fa($administrador, $ip, $sessao);

            return null;
        }

        $codigos = [];
        for ($i = 0; $i < self::CODIGOS_RECUPERACAO; $i++) {
            $codigos[] = implode('-', str_split(strtolower(bin2hex(random_bytes(6))), 4));
        }
        $this->_autenticar($administrador, [
            'totp_segredo' => Segredos::cifrar($segredo),
            'totp_confirmado_em' => (new Time())->timezone('UTC')->format('Y-m-d H:i:s'),
            'totp_ultimo_passo' => $passo,
            'codigos_recuperacao' => array_map(fn ($codigoRecuperacao) => hash('sha256', $codigoRecuperacao), $codigos),
        ], $sessao, $ip, ['metodo' => 'totp', 'configuracao' => true]);
        RegistoAuditoria::evento('auth.2fa_configurado', Ator::administrador($administrador), null, '2FA configurado', [], $ip);

        return $codigos;
    }

/**
 * Administrador autenticado (palavra-passe e 2FA, sessão não expirada), ou null.
 *
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @return \Nata\ORM\Entity|null
 */
    public function autenticado(Session $sessao): ?Entity {
        if ($sessao->read('Plataforma.estado') !== self::AUTENTICADO) {
            return null;
        }
        $agora = time();
        $expirada = $agora - (int)$sessao->read('Plataforma.atividade') > (int)Configure::read('Login.inatividadeSegundos')
            || $agora - (int)$sessao->read('Plataforma.inicio') > (int)Configure::read('Login.duracaoMaximaSegundos');
        $administrador = $expirada ? null : TableRegistry::get('Auth.AdministradoresPlataforma')->ativoPorId((int)$sessao->read('Plataforma.administrador_id'));
        if ($administrador === null) {
            $sessao->destroy();
            $sessao->renew();

            return null;
        }
        $sessao->write('Plataforma.atividade', $agora);

        return $administrador;
    }

/**
 * Termina a sessão.
 *
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @param string $ip IP do pedido.
 * @return void
 */
    public function sair(Session $sessao, string $ip): void {
        $administrador = $this->autenticado($sessao);
        if ($administrador !== null) {
            RegistoAuditoria::evento('auth.logout', Ator::administrador($administrador), null, 'Logout da plataforma', [], $ip);
        }
        $sessao->destroy();
        $sessao->renew();
    }

/**
 * Marca a sessão como autenticada e regista o login.
 *
 * @param \Nata\ORM\Entity $administrador Administrador.
 * @param array $alteracoes Alterações a gravar no administrador.
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @param string $ip IP do pedido.
 * @param array $detalhes Detalhes de auditoria.
 * @return void
 */
    private function _autenticar(Entity $administrador, array $alteracoes, Session $sessao, string $ip, array $detalhes): void {
        $alteracoes['ultimo_login_em'] = (new Time())->timezone('UTC')->format('Y-m-d H:i:s');
        if (isset($alteracoes['codigos_recuperacao'])) {
            $alteracoes['codigos_recuperacao'] = json_encode(array_values($alteracoes['codigos_recuperacao']));
        }
        TableRegistry::get('Auth.AdministradoresPlataforma')->updateAll($alteracoes, ['id' => $administrador->id]);

        $agora = time();
        $sessao->renew();
        $sessao->write('Plataforma.estado', self::AUTENTICADO);
        $sessao->write('Plataforma.inicio', $agora);
        $sessao->write('Plataforma.atividade', $agora);
        $sessao->delete('Plataforma.segredo_novo');
        $sessao->delete('Plataforma.pendente_ate');
        $sessao->delete('Plataforma.tentativas_2fa');
        RegistoAuditoria::evento('auth.login', Ator::administrador($administrador), null, 'Login na plataforma', $detalhes + ['area' => 'plataforma'], $ip);
    }

/**
 * Códigos de recuperação que sobram depois de usar $codigo, ou null se não for um deles.
 *
 * @param \Nata\ORM\Entity $administrador Administrador.
 * @param string $codigo Código escrito.
 * @return array<int, string>|null Hashes que sobram.
 */
    private function _semCodigoRecuperacao(Entity $administrador, string $codigo): ?array {
        $hashes = $administrador->codigos_recuperacao;
        if (is_string($hashes)) {
            $hashes = json_decode($hashes, true);
        }
        $hashes = is_array($hashes) ? $hashes : [];
        $procurado = hash('sha256', strtolower(trim($codigo)));
        foreach ($hashes as $indice => $hash) {
            if (is_string($hash) && hash_equals($hash, $procurado)) {
                unset($hashes[$indice]);

                return array_values($hashes);
            }
        }

        return null;
    }

/**
 * Regista uma falha do 2FA; ao fim de Login.tentativas2fa, termina o passo.
 *
 * @param \Nata\ORM\Entity $administrador Administrador.
 * @param string $ip IP do pedido.
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @return bool Sempre false.
 */
    private function _falha2fa(Entity $administrador, string $ip, Session $sessao): bool {
        $tentativas = (int)$sessao->read('Plataforma.tentativas_2fa') + 1;
        $sessao->write('Plataforma.tentativas_2fa', $tentativas);
        RegistoAuditoria::evento('auth.2fa_falhado', Ator::administrador($administrador), null, 'Código 2FA errado', ['tentativa' => $tentativas], $ip, false);
        if ($tentativas >= (int)Configure::read('Login.tentativas2fa')) {
            $sessao->destroy();
            $sessao->renew();
        }

        return false;
    }

}
