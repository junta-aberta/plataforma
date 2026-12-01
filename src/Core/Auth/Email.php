<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use Normalizer;

/**
 * Normalização de emails das contas.
 *
 * O mesmo email com maiúsculas ou espaços diferentes é o mesmo email: as contas
 * guardam-no normalizado e todas as pesquisas normalizam o que foi escrito.
 */
class Email {

/**
 * Email normalizado: sem espaços nas pontas, Unicode NFC, em minúsculas.
 *
 * @param string $email Email tal como foi escrito.
 * @return string
 */
    public static function normalizar(string $email): string {
        $email = trim($email);
        $normalizado = Normalizer::normalize($email, Normalizer::FORM_C);
        if (is_string($normalizado)) {
            $email = $normalizado;
        }

        return mb_strtolower($email, 'UTF-8');
    }

/**
 * Se o email (já normalizado) tem um formato válido.
 *
 * @param string $email Email.
 * @return bool
 */
    public static function valido(string $email): bool {
        return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE) !== false;
    }

}
