<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Middleware;

use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use Nata\Http\Session;

/**
 * Binds the session to the tenant where it was created.
 *
 * On login (after Auth::setUser()), bind() stores the tenant_id in the
 * session. On every request, a session with the tenant_id of another tenant
 * is destroyed: a session created on one tenant never authenticates on
 * another. App\Controller\Traits\AuthUser also refuses an Auth user whose
 * session is not bound to the current tenant.
 *
 * The session cookie is host-only (no Domain attribute), Secure, HttpOnly and
 * SameSite=Lax (config/bootstrap.inc.php, Session).
 */
class TenantSession implements MiddlewareInterface {

/**
 * Session key holding the tenant.
 *
 * @var string
 */
    public const KEY = 'Tenancy.tenant_id';

/**
 * Session namespace of the platform administration (the Auth component's
 * 'Platform.Admin', the second-factor marker and the pending login step of
 * App\Core\Auth\Platform\PlatformLogin): any data in it marks a platform session.
 *
 * @var string
 */
    public const PLATFORM_KEY = 'Platform';

/**
 * Checks the request session and continues the queue.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Rest of the queue.
 * @return \Nata\Http\Response
 */
    public function process(Request $request, Response $response, Runner $next) {
        // Without a session cookie there is no session to check (and an anonymous
        // visitor does not open a session just by visiting the site). This is
        // intentional and stays even after NATAPHP-2 was fixed (it is not a
        // workaround).
        $cookieName = (string)Configure::read('Session.cookie');
        if ($cookieName !== '' && $request->cookies($cookieName) !== null) {
            self::check($request->getSession());
        }

        return $next->process($request, $response);
    }

/**
 * Destroys the session if it belongs to another tenant or to another area.
 *
 * - Tenant host: a session of another tenant, or of the platform
 *   administration, is destroyed.
 * - Platform host (no tenant): a tenant session is destroyed.
 *
 * @param \Nata\Http\Session $session Request session.
 * @return bool True if the session was destroyed.
 */
    public static function check(Session $session): bool {
        $sessionTenantId = $session->read(self::KEY);
        $isPlatformSession = $session->read(self::PLATFORM_KEY) !== null;

        if (TenantContext::isSet()) {
            $isForeign = $isPlatformSession || ($sessionTenantId !== null && (int)$sessionTenantId !== TenantContext::id());
        } else {
            $isForeign = $sessionTenantId !== null;
        }
        if (!$isForeign) {
            return false;
        }

        $session->destroy();

        return true;
    }

/**
 * Binds the session to the current tenant (on login), with a new session id.
 *
 * @param \Nata\Http\Session $session Request session.
 * @return void
 */
    public static function bind(Session $session): void {
        $session->renew();
        $session->write(self::KEY, TenantContext::id());
    }

}
