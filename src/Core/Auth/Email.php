<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use Normalizer;

/**
 * Normalization of account emails.
 *
 * The same email with different case or spaces is the same email: accounts
 * store it normalized and every lookup normalizes what was typed.
 */
class Email {

/**
 * Normalized email: trimmed, Unicode NFC, lowercase.
 *
 * @param string $email Email as typed.
 * @return string
 */
    public static function normalize(string $email): string {
        $email = trim($email);
        $normalized = Normalizer::normalize($email, Normalizer::FORM_C);
        if (is_string($normalized)) {
            $email = $normalized;
        }

        return mb_strtolower($email, 'UTF-8');
    }

/**
 * Whether the email (already normalized) has a valid format.
 *
 * @param string $email Email.
 * @return bool
 */
    public static function isValid(string $email): bool {
        return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE) !== false;
    }

}
