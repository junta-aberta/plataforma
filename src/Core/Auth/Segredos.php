<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use Nata\Core\Configure;
use RuntimeException;

/**
 * HMAC e cifra simétrica com as chaves do ambiente (Seguranca.*).
 *
 * Sem chave configurada (32 bytes em base64), falha: nunca se usa uma chave por
 * omissão.
 */
class Segredos {

/**
 * HMAC-SHA256 de um valor (ex. email normalizado nas falhas de login).
 *
 * @param string $valor Valor.
 * @return string 64 caracteres hexadecimais.
 */
    public static function hmac(string $valor): string {
        return hash_hmac('sha256', $valor, self::_chave('chaveHmac'));
    }

/**
 * Cifra um segredo (sodium secretbox, com nonce aleatório).
 *
 * @param string $segredo Segredo em claro.
 * @return string base64 de nonce + texto cifrado.
 */
    public static function cifrar(string $segredo): string {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce . sodium_crypto_secretbox($segredo, $nonce, self::_chave('chaveSegredos')));
    }

/**
 * Decifra um segredo cifrado por cifrar().
 *
 * @param string $cifrado base64 de nonce + texto cifrado.
 * @return string Segredo em claro.
 * @throws \RuntimeException Se não for possível decifrar (chave errada ou dados alterados).
 */
    public static function decifrar(string $cifrado): string {
        $bytes = base64_decode($cifrado, true);
        if ($bytes === false || strlen($bytes) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Segredo cifrado inválido.');
        }
        $claro = sodium_crypto_secretbox_open(
            substr($bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            self::_chave('chaveSegredos')
        );
        if ($claro === false) {
            throw new RuntimeException('Não foi possível decifrar o segredo.');
        }

        return $claro;
    }

/**
 * Chave de 32 bytes da configuração.
 *
 * @param string $nome chaveHmac ou chaveSegredos.
 * @return string
 * @throws \RuntimeException Chave em falta ou com tamanho errado.
 */
    private static function _chave(string $nome): string {
        $chave = base64_decode((string)Configure::read('Seguranca.' . $nome), true);
        if ($chave === false || strlen($chave) !== 32) {
            throw new RuntimeException(sprintf('Falta a chave Seguranca.%s (32 bytes em base64, ver .env.example).', $nome));
        }

        return $chave;
    }

}
