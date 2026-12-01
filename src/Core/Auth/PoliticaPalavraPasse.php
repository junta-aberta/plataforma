<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use Nata\Core\Configure;

/**
 * Regras das palavras-passe: comprimento mínimo e recusa das óbvias. Sem regras
 * de composição (maiúsculas, símbolos): o comprimento protege mais.
 */
class PoliticaPalavraPasse {

/**
 * Palavras-passe óbvias (comparadas sem maiúsculas nem espaços).
 *
 * @var array<int, string>
 */
    private const OBVIAS = [
        '123456789012', '1234567890123', '12345678901234', 'qwertyuiop12', 'qwertyuiopas',
        'password1234', 'passwordpassword', 'palavrapasse', 'palavra-passe', 'palavrapasse1',
        'iloveyou1234', 'portugal1234', 'benfica12345', 'sporting1234', 'fcporto12345',
        'juntadefreguesia', 'freguesia123', 'freguesia1234', 'administrador', 'administrador1',
    ];

/**
 * Mensagem de erro, ou null se a palavra-passe for aceite.
 *
 * @param string $palavraPasse Palavra-passe.
 * @param string $email Email da conta (não pode ser parte óbvia da palavra-passe).
 * @return string|null
 */
    public static function erro(string $palavraPasse, string $email = ''): ?string {
        $minimo = (int)Configure::read('Login.minimoPalavraPasse');
        if (mb_strlen($palavraPasse, 'UTF-8') < $minimo) {
            return sprintf('A palavra-passe tem de ter pelo menos %d caracteres.', $minimo);
        }

        $simplificada = mb_strtolower(preg_replace('/\s+/u', '', $palavraPasse), 'UTF-8');
        if (in_array($simplificada, self::OBVIAS, true) || count(array_unique(mb_str_split($simplificada, 1, 'UTF-8'))) <= 2) {
            return 'Essa palavra-passe é demasiado fácil de adivinhar. Escolha outra.';
        }

        $local = mb_strtolower((string)strstr($email, '@', true), 'UTF-8');
        if ($local !== '' && mb_strlen($local, 'UTF-8') >= 4 && str_contains($simplificada, $local)) {
            return 'A palavra-passe não pode conter o seu email.';
        }

        return null;
    }

}
