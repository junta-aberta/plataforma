<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use Nata\Core\Configure;
use Nata\Http\Session;

/**
 * Session rules of the tenant accounts, on top of NataPHP's Auth component.
 *
 * The Auth component keeps the user (id and table) under USER_KEY; this class
 * keeps, next to it, the start and last activity instants, and says when the
 * session expired (idle time or maximum duration, Login.idleSeconds and
 * Login.maxDurationSeconds). The user and the roles are read from the database
 * on every request (App\Controller\Traits\AuthUser): a deactivated account or a
 * revoked role take effect immediately.
 */
class UserSession {

/**
 * Session key of the Auth component (its sessionKey) in the tenant area.
 *
 * @var string
 */
    public const USER_KEY = 'Auth.User';

/**
 * Key of the session start instant.
 *
 * @var string
 */
    public const STARTED_KEY = 'Auth.started';

/**
 * Key of the last activity instant.
 *
 * @var string
 */
    public const ACTIVITY_KEY = 'Auth.activity';

/**
 * Records the start of the session (right after Auth::setUser()).
 *
 * @param \Nata\Http\Session $session Request session.
 * @return void
 */
    public static function start(Session $session): void {
        $now = time();
        $session->write(self::STARTED_KEY, $now);
        $session->write(self::ACTIVITY_KEY, $now);
    }

/**
 * Whether the session expired: idle for longer than Login.idleSeconds, older
 * than Login.maxDurationSeconds, or without the instants of start().
 *
 * @param \Nata\Http\Session $session Request session.
 * @return bool
 */
    public static function expired(Session $session): bool {
        $startedAt = $session->read(self::STARTED_KEY);
        $lastActivityAt = $session->read(self::ACTIVITY_KEY);
        if ($startedAt === null || $lastActivityAt === null) {
            return true;
        }
        $now = time();

        return $now - (int)$lastActivityAt > (int)Configure::read('Login.idleSeconds')
            || $now - (int)$startedAt > (int)Configure::read('Login.maxDurationSeconds');
    }

/**
 * Records activity now (every request of an authenticated user).
 *
 * @param \Nata\Http\Session $session Request session.
 * @return void
 */
    public static function touch(Session $session): void {
        $session->write(self::ACTIVITY_KEY, time());
    }

/**
 * Forgets the instants (after Auth::logout()).
 *
 * @param \Nata\Http\Session $session Request session.
 * @return void
 */
    public static function forget(Session $session): void {
        $session->delete(self::STARTED_KEY);
        $session->delete(self::ACTIVITY_KEY);
    }

}
