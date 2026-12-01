<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use Nata\Console\Command;
use Nata\ORM\Entity;

/**
 * Quem faz uma ação auditada.
 */
final class Ator {

/**
 * Constrói o ator.
 *
 * @param string $tipo utilizador, administrador, consola ou anonimo.
 * @param string $identificador Id do utilizador/administrador, classe do comando, ou ''.
 */
    private function __construct(
        public readonly string $tipo,
        public readonly string $identificador
    ) {}

/**
 * Um utilizador de uma freguesia.
 *
 * @param \Nata\ORM\Entity $utilizador Utilizador.
 * @return self
 */
    public static function utilizador(Entity $utilizador): self {
        return new self('utilizador', (string)$utilizador->id);
    }

/**
 * Um administrador da plataforma.
 *
 * @param \Nata\ORM\Entity $administrador Administrador.
 * @return self
 */
    public static function administrador(Entity $administrador): self {
        return new self('administrador', (string)$administrador->id);
    }

/**
 * Um comando de consola.
 *
 * @param \Nata\Console\Command $comando Comando.
 * @return self
 */
    public static function consola(Command $comando): self {
        return new self('consola', get_class($comando));
    }

/**
 * Alguém ainda não identificado (ex. uma tentativa de login).
 *
 * @return self
 */
    public static function anonimo(): self {
        return new self('anonimo', '');
    }

}
