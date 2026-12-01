<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Auth\Platform\PlatformLogin;
use LogicException;
use Nata\Console\Command;
use Nata\Http\Session;

/**
 * Global administration authorization: the only way to disable tenant scoping
 * (TenantContext::withoutScoping) or to act on another tenant
 * (TenantContext::runAs).
 *
 * The constructor is private. It is only issued:
 *  - forConsole(): by a console command (seeds, migrations, maintenance);
 *  - forPlatformAdmin(): for the platform administrator authenticated in the
 *    session, with password and 2FA (global table platform_admins): the Auth
 *    user of the platform area and the second-factor marker (PlatformLogin).
 * Every use is recorded in the audit_log with the type and identifier of whoever
 * obtained it.
 */
final class GlobalAuthorization {

/**
 * Origin: console command.
 *
 * @var string
 */
    public const CONSOLE = 'console';

/**
 * Origin: platform administrator (with 2FA).
 *
 * @var string
 */
    public const PLATFORM_ADMIN = 'platform_admin';

/**
 * Builds the authorization (only through the issuing methods).
 *
 * @param string $type Origin (CONSOLE or PLATFORM_ADMIN).
 * @param string $identifier Who obtained it (command name, platform admin id).
 */
    private function __construct(
        public readonly string $type,
        public readonly string $identifier
    ) {}

/**
 * Authorization for a console command.
 *
 * @param \Nata\Console\Command $command Running command.
 * @return self
 * @throws \LogicException Outside the command line.
 */
    public static function forConsole(Command $command): self {
        if (PHP_SAPI !== 'cli') {
            throw new LogicException('Console authorization outside the command line.');
        }

        return new self(self::CONSOLE, get_class($command));
    }

/**
 * Authorization for the platform administrator authenticated in the session
 * (with password and 2FA).
 *
 * @param \Nata\Http\Session $session Request session (platform host).
 * @param \App\Core\Auth\Platform\PlatformLogin|null $login Login service.
 * @return self
 * @throws \LogicException No platform administrator authenticated with 2FA.
 */
    public static function forPlatformAdmin(Session $session, ?PlatformLogin $login = null): self {
        $platformAdmin = ($login ?? new PlatformLogin())->authenticated($session);
        if ($platformAdmin === null) {
            throw new LogicException('Only a platform administrator authenticated with 2FA obtains a global authorization.');
        }

        return new self(self::PLATFORM_ADMIN, (string)$platformAdmin->id);
    }

}
