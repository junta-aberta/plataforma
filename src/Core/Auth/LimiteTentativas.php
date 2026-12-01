<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use Nata\Cache\RateLimiter;
use Nata\Core\Configure;

/**
 * Limite de tentativas de login FALHADAS, por (âmbito, email) e por (âmbito, IP).
 *
 * Só as falhas contam: muitos funcionários e fregueses atrás do mesmo IP (a rede
 * da junta) a entrar com sucesso nunca são bloqueados. O email entra só como
 * HMAC, e conta-se para qualquer email, exista conta ou não, para que o bloqueio
 * não revele que emails têm conta.
 */
class LimiteTentativas {

/**
 * Limitador do NataPHP (cache 'rate_limit').
 *
 * @var \Nata\Cache\RateLimiter
 */
    private RateLimiter $_limitador;

/**
 * Constrói o limite.
 *
 * @param \Nata\Cache\RateLimiter|null $limitador Limitador (por omissão, cache 'rate_limit').
 */
    public function __construct(?RateLimiter $limitador = null) {
        $this->_limitador = $limitador ?? new RateLimiter('rate_limit');
    }

/**
 * Se as falhas recentes já atingiram o limite do email ou do IP.
 *
 * @param string $ambito 'tenant-<id>' ou 'plataforma'.
 * @param string $emailHmac HMAC do email normalizado.
 * @param string $ip IP do pedido.
 * @return bool
 */
    public function bloqueado(string $ambito, string $emailHmac, string $ip): bool {
        $janela = (int)Configure::read('Login.janelaSegundos');

        return $this->_limitador->remaining($this->_baldeEmail($ambito, $emailHmac), (int)Configure::read('Login.falhasPorEmail'), $janela) === 0
            || $this->_limitador->remaining($this->_baldeIp($ambito, $ip), (int)Configure::read('Login.falhasPorIp'), $janela) === 0;
    }

/**
 * Regista uma tentativa falhada.
 *
 * @param string $ambito 'tenant-<id>' ou 'plataforma'.
 * @param string $emailHmac HMAC do email normalizado.
 * @param string $ip IP do pedido.
 * @return void
 */
    public function registarFalha(string $ambito, string $emailHmac, string $ip): void {
        $janela = (int)Configure::read('Login.janelaSegundos');
        $this->_limitador->hit($this->_baldeEmail($ambito, $emailHmac), (int)Configure::read('Login.falhasPorEmail'), $janela);
        $this->_limitador->hit($this->_baldeIp($ambito, $ip), (int)Configure::read('Login.falhasPorIp'), $janela);
    }

/**
 * Esquece as falhas do email depois de um login com sucesso (as do IP ficam: são
 * de outras pessoas ou de um ataque).
 *
 * @param string $ambito 'tenant-<id>' ou 'plataforma'.
 * @param string $emailHmac HMAC do email normalizado.
 * @return void
 */
    public function limparEmail(string $ambito, string $emailHmac): void {
        $this->_limitador->reset($this->_baldeEmail($ambito, $emailHmac));
    }

/**
 * Balde das falhas de um email.
 *
 * @param string $ambito Âmbito.
 * @param string $emailHmac HMAC do email.
 * @return string
 */
    private function _baldeEmail(string $ambito, string $emailHmac): string {
        return 'login_' . $ambito . '_email_' . $emailHmac;
    }

/**
 * Balde das falhas de um IP.
 *
 * @param string $ambito Âmbito.
 * @param string $ip IP.
 * @return string
 */
    private function _baldeIp(string $ambito, string $ip): string {
        return 'login_' . $ambito . '_ip_' . hash('sha256', $ip);
    }

}
