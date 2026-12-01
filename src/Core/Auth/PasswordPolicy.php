<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use Nata\Core\Configure;

/**
 * Password rules: minimum length and rejection of obvious passwords. No
 * composition rules (uppercase, symbols): length protects more.
 */
class PasswordPolicy {

/**
 * Obvious passwords (compared ignoring case and whitespace).
 *
 * @var array<int, string>
 */
    private const OBVIOUS = [
        '123456789012', '1234567890123', '12345678901234', 'qwertyuiop12', 'qwertyuiopas',
        'password1234', 'passwordpassword', 'palavrapasse', 'palavra-passe', 'palavrapasse1',
        'iloveyou1234', 'portugal1234', 'benfica12345', 'sporting1234', 'fcporto12345',
        'juntadefreguesia', 'freguesia123', 'freguesia1234', 'administrador', 'administrador1',
    ];

/**
 * Error message (shown to the user, in pt-PT), or null if the password is accepted.
 *
 * @param string $password Password.
 * @param string $email Account email (may not be an obvious part of the password).
 * @return string|null
 */
    public static function error(string $password, string $email = ''): ?string {
        $minimumLength = (int)Configure::read('Login.passwordMinLength');
        if (mb_strlen($password, 'UTF-8') < $minimumLength) {
            return sprintf('A palavra-passe tem de ter pelo menos %d caracteres.', $minimumLength);
        }

        $simplified = mb_strtolower(preg_replace('/\s+/u', '', $password), 'UTF-8');
        if (in_array($simplified, self::OBVIOUS, true) || count(array_unique(mb_str_split($simplified, 1, 'UTF-8'))) <= 2) {
            return 'Essa palavra-passe é demasiado fácil de adivinhar. Escolha outra.';
        }

        $localPart = mb_strtolower((string)strstr($email, '@', true), 'UTF-8');
        if ($localPart !== '' && mb_strlen($localPart, 'UTF-8') >= 4 && str_contains($simplified, $localPart)) {
            return 'A palavra-passe não pode conter o seu email.';
        }

        return null;
    }

}
