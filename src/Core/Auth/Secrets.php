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
 * HMAC and symmetric encryption with the keys from the environment (Secrets.*).
 *
 * Without a configured key (32 bytes in base64), it fails: a default key is
 * never used.
 */
class Secrets {

/**
 * HMAC-SHA256 of a value (e.g. the normalized email in login failures).
 *
 * @param string $value Value.
 * @return string 64 hexadecimal characters.
 * @throws \RuntimeException Missing or invalid key.
 */
    public static function hmac(string $value): string {
        return hash_hmac('sha256', $value, self::_key('hmacKey'));
    }

/**
 * Encrypts a secret (sodium secretbox, with a random nonce).
 *
 * @param string $secret Plain secret.
 * @return string base64 of nonce + ciphertext.
 * @throws \RuntimeException Missing or invalid key.
 */
    public static function encrypt(string $secret): string {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce . sodium_crypto_secretbox($secret, $nonce, self::_key('encryptionKey')));
    }

/**
 * Decrypts a secret encrypted by encrypt().
 *
 * @param string $encrypted base64 of nonce + ciphertext.
 * @return string Plain secret.
 * @throws \RuntimeException If it cannot be decrypted (wrong key or tampered data).
 */
    public static function decrypt(string $encrypted): string {
        $bytes = base64_decode($encrypted, true);
        if ($bytes === false || strlen($bytes) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Invalid encrypted secret.');
        }
        $plaintext = sodium_crypto_secretbox_open(
            substr($bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            self::_key('encryptionKey')
        );
        if ($plaintext === false) {
            throw new RuntimeException('Could not decrypt the secret.');
        }

        return $plaintext;
    }

/**
 * 32-byte key from the configuration.
 *
 * @param string $name hmacKey or encryptionKey.
 * @return string
 * @throws \RuntimeException Missing key or key with the wrong size.
 */
    private static function _key(string $name): string {
        $key = base64_decode((string)Configure::read('Secrets.' . $name), true);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException(sprintf('Missing key Secrets.%s (32 bytes in base64, see .env.example).', $name));
        }

        return $key;
    }

}
