<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Audit\RegistoAuditoria;
use App\Core\Tenancy\TenantContext;
use Nata\Http\Session;
use Nata\I18n\Time;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Login com email e palavra-passe nas freguesias.
 *
 * - Não revela se um email tem conta: todas as falhas devolvem o mesmo resultado
 *   e a palavra-passe é sempre verificada (com um hash fictício de custo igual
 *   quando não há conta ou a conta não tem palavra-passe), para que o tempo de
 *   resposta seja o mesmo.
 * - Uma conta sem palavra-passe nunca entra por aqui.
 * - Resiste à força bruta: limite de tentativas FALHADAS por email e por IP
 *   (LimiteTentativas); os logins com sucesso nunca contam.
 * - Logins, logouts e falhas ficam no audit_log (o email só como HMAC).
 */
class ServicoLogin {

/**
 * Hash bcrypt (custo 10, o de PASSWORD_DEFAULT) de uma palavra-passe aleatória
 * desconhecida: verificado quando não há hash real, para igualar o tempo.
 *
 * @var string
 */
    public const HASH_FICTICIO = '$2y$10$s04C09.qxsMOPKrtKuH5Ie4EElHIuUujJ9urbbU.WCFWAfmbQ6zgC';

/**
 * Mensagem única para todas as falhas.
 *
 * @var string
 */
    public const MENSAGEM_FALHA = 'Não foi possível entrar. Verifique os dados ou tente mais tarde.';

/**
 * Limite de tentativas.
 *
 * @var \App\Core\Auth\LimiteTentativas
 */
    private LimiteTentativas $_limite;

/**
 * Constrói o serviço.
 *
 * @param \App\Core\Auth\LimiteTentativas|null $limite Limite de tentativas.
 */
    public function __construct(?LimiteTentativas $limite = null) {
        $this->_limite = $limite ?? new LimiteTentativas();
    }

/**
 * Tenta iniciar sessão na freguesia atual.
 *
 * @param string $email Email tal como foi escrito.
 * @param string $palavraPasse Palavra-passe.
 * @param string $ip IP do pedido.
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @return \Nata\ORM\Entity|null O utilizador, ou null (sempre a mesma resposta em qualquer falha).
 */
    public function entrar(string $email, string $palavraPasse, string $ip, Session $sessao): ?Entity {
        $tenantId = TenantContext::id();
        $ambito = 'tenant-' . $tenantId;
        $emailHmac = Segredos::hmac(Email::normalizar($email));

        $bloqueado = $this->_limite->bloqueado($ambito, $emailHmac, $ip);
        $utilizador = $bloqueado ? null : TableRegistry::get('Auth.Utilizadores')->ativoPorEmail($email);
        $hash = $utilizador?->password_hash;
        $hashValido = is_string($hash) && $hash !== '';

        // Verifica sempre um hash (real ou fictício): o tempo não depende de haver conta.
        $correta = password_verify($palavraPasse, $hashValido ? $hash : self::HASH_FICTICIO);

        if ($bloqueado || !$hashValido || !$correta) {
            $motivo = match (true) {
                $bloqueado => 'bloqueado',
                $utilizador === null => 'sem_conta',
                !$hashValido => 'sem_palavra_passe',
                default => 'palavra_passe_errada',
            };
            if (!$bloqueado) {
                $this->_limite->registarFalha($ambito, $emailHmac, $ip);
            }
            RegistoAuditoria::evento('auth.login_falhado', Ator::anonimo(), $tenantId, 'Falha de login', [
                'email_hmac' => $emailHmac,
                'motivo' => $motivo,
            ], $ip, false);

            return null;
        }

        $this->_limite->limparEmail($ambito, $emailHmac);
        $alteracoes = ['ultimo_login_em' => (new Time())->timezone('UTC')->format('Y-m-d H:i:s')];
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $alteracoes['password_hash'] = password_hash($palavraPasse, PASSWORD_DEFAULT);
        }
        TableRegistry::get('Auth.Utilizadores')->updateAll($alteracoes, ['id' => $utilizador->id]);

        SessaoUtilizador::iniciar($sessao, $utilizador);
        RegistoAuditoria::evento('auth.login', Ator::utilizador($utilizador), $tenantId, 'Login', [], $ip);

        return $utilizador;
    }

/**
 * Termina a sessão do utilizador autenticado (se houver).
 *
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @param string $ip IP do pedido.
 * @return void
 */
    public function sair(Session $sessao, string $ip): void {
        $utilizador = SessaoUtilizador::atual($sessao);
        if ($utilizador !== null) {
            RegistoAuditoria::evento('auth.logout', Ator::utilizador($utilizador), TenantContext::id(), 'Logout', [], $ip);
        }
        SessaoUtilizador::terminar($sessao);
    }

}
