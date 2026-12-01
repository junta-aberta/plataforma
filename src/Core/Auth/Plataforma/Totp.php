<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Plataforma;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use OTPHP\TOTP as TotpBiblioteca;
use Psr\Clock\ClockInterface;

/**
 * Códigos TOTP (RFC 6238, 6 algarismos, 30 s) dos administradores da plataforma.
 *
 * Usa spomky-labs/otphp e chillerlan/php-qrcode. O QR é gerado na instalação
 * (SVG em data URI): o segredo nunca sai para serviços de terceiros.
 */
class Totp {

/**
 * Duração de cada passo, em segundos.
 *
 * @var int
 */
    public const PERIODO = 30;

/**
 * Relógio.
 *
 * @var \Psr\Clock\ClockInterface
 */
    private ClockInterface $_relogio;

/**
 * Constrói o serviço.
 *
 * @param \Psr\Clock\ClockInterface|null $relogio Relógio (por omissão, o do sistema).
 */
    public function __construct(?ClockInterface $relogio = null) {
        $this->_relogio = $relogio ?? new Relogio();
    }

/**
 * Novo segredo (base32).
 *
 * @return string
 */
    public function novoSegredo(): string {
        return TotpBiblioteca::generate($this->_relogio)->getSecret();
    }

/**
 * URI otpauth:// para as aplicações de autenticação.
 *
 * @param string $segredo Segredo.
 * @param string $email Email do administrador (etiqueta).
 * @return string
 */
    public function uri(string $segredo, string $email): string {
        $totp = TotpBiblioteca::createFromSecret($segredo, $this->_relogio);
        $totp->setLabel($email);
        $totp->setIssuer('Junta Aberta');

        return $totp->getProvisioningUri();
    }

/**
 * QR do URI, como SVG em data URI (gerado localmente).
 *
 * @param string $uri URI otpauth://.
 * @return string
 */
    public function qr(string $uri): string {
        return (string)(new QRCode(new QROptions(['outputBase64' => true])))->render($uri);
    }

/**
 * Passo de 30 s em que o código é válido (aceita o passo anterior e o seguinte),
 * ou null se o código não for válido.
 *
 * @param string $segredo Segredo.
 * @param string $codigo Código escrito.
 * @return int|null Passo aceite (para recusar a reutilização).
 */
    public function passoValido(string $segredo, string $codigo): ?int {
        $codigo = preg_replace('/\s+/', '', $codigo);
        if (!preg_match('/^\d{6}$/', (string)$codigo)) {
            return null;
        }
        $totp = TotpBiblioteca::createFromSecret($segredo, $this->_relogio);
        $agora = $this->_relogio->now()->getTimestamp();
        foreach ([0, -1, 1] as $desvio) {
            $instante = $agora + $desvio * self::PERIODO;
            if (hash_equals($totp->at($instante), (string)$codigo)) {
                return intdiv($instante, self::PERIODO);
            }
        }

        return null;
    }

/**
 * Código atual de um segredo (para testes e diagnóstico).
 *
 * @param string $segredo Segredo.
 * @return string
 */
    public function codigoAtual(string $segredo): string {
        return TotpBiblioteca::createFromSecret($segredo, $this->_relogio)->now();
    }

}
