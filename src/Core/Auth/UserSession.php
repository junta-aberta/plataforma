<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Auth\Middleware\TenantSession;
use Nata\Core\Configure;
use Nata\Http\Session;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Authenticated user of a tenant, stored in the session.
 *
 * The session only stores the id and the start and last activity instants. The
 * user and the roles are read from the database on every request: a deactivated
 * account or a revoked role take effect immediately.
 */
class UserSession {

/**
 * Key of the user id.
 *
 * @var string
 */
    public const ID_KEY = 'Auth.user_id';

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
 * Starts the user's session on the current tenant.
 *
 * The session id is renewed here (TenantSession::bind() calls renew()),
 * against session fixation.
 *
 * @param \Nata\Http\Session $session Request session.
 * @param \Nata\ORM\Entity $user User.
 * @return void
 */
    public static function start(Session $session, Entity $user): void {
        TenantSession::bind($session);
        $now = time();
        $session->write(self::ID_KEY, (int)$user->id);
        $session->write(self::STARTED_KEY, $now);
        $session->write(self::ACTIVITY_KEY, $now);
    }

/**
 * Authenticated user, or null. Ends an expired session (idle time or maximum
 * duration) or the session of a deactivated account.
 *
 * @param \Nata\Http\Session $session Request session.
 * @return \Nata\ORM\Entity|null
 */
    public static function current(Session $session): ?Entity {
        $userId = $session->read(self::ID_KEY);
        if ($userId === null) {
            return null;
        }

        $now = time();
        $startedAt = (int)$session->read(self::STARTED_KEY);
        $lastActivityAt = (int)$session->read(self::ACTIVITY_KEY);
        $expired = $now - $lastActivityAt > (int)Configure::read('Login.idleSeconds')
            || $now - $startedAt > (int)Configure::read('Login.maxDurationSeconds');
        $user = $expired ? null : TableRegistry::get('Auth.Users')->activeById((int)$userId);
        if ($user === null) {
            self::end($session);

            return null;
        }

        $session->write(self::ACTIVITY_KEY, $now);

        return $user;
    }

/**
 * Ends the session (destroys the data and renews the id).
 *
 * @param \Nata\Http\Session $session Request session.
 * @return void
 */
    public static function end(Session $session): void {
        $session->destroy();
        $session->renew();
    }

}
