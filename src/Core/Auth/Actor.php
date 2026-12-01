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
 * Who performs an audited action.
 */
final class Actor {

/**
 * Builds the actor.
 *
 * @param string $type user, platform_admin, console or anonymous.
 * @param string $identifier Id of the user/platform admin, command class, or ''.
 */
    private function __construct(
        public readonly string $type,
        public readonly string $identifier
    ) {}

/**
 * A user of a tenant.
 *
 * @param \Nata\ORM\Entity $user User.
 * @return self
 */
    public static function user(Entity $user): self {
        return new self('user', (string)$user->id);
    }

/**
 * A platform administrator.
 *
 * @param \Nata\ORM\Entity $platformAdmin Platform administrator.
 * @return self
 */
    public static function platformAdmin(Entity $platformAdmin): self {
        return new self('platform_admin', (string)$platformAdmin->id);
    }

/**
 * A console command.
 *
 * @param \Nata\Console\Command $command Command.
 * @return self
 */
    public static function console(Command $command): self {
        return new self('console', get_class($command));
    }

/**
 * Someone not yet identified (e.g. a login attempt).
 *
 * @return self
 */
    public static function anonymous(): self {
        return new self('anonymous', '');
    }

}
