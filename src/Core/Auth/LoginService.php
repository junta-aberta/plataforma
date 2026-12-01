<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Audit\AuditLogger;
use App\Core\Tenancy\TenantContext;
use Nata\I18n\Time;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Login with email and password on the tenants.
 *
 * - Does not reveal whether an email has an account: every failure returns the
 *   same result and the password is always verified (against a dummy hash of
 *   equal cost when there is no account or the account has no password), so
 *   that the response time is the same.
 * - An account without a password never logs in here.
 * - Resists brute force: limit on FAILED attempts per email and per IP
 *   (LoginThrottle); successful logins never count.
 * - Logins, logouts and failures go to the audit_log (the email only as an HMAC).
 *
 * It does not touch the session: on success the controller opens it with the
 * Auth component (Auth::setUser(), which renews the session id), records the
 * instants (UserSession::start()) and binds it to the tenant (TenantSession::bind()).
 */
class LoginService {

/**
 * Bcrypt hash (cost 10, the one of PASSWORD_DEFAULT) of an unknown random
 * password: verified when there is no real hash, to equalize the time.
 *
 * @var string
 */
    public const DUMMY_HASH = '$2y$10$s04C09.qxsMOPKrtKuH5Ie4EElHIuUujJ9urbbU.WCFWAfmbQ6zgC';

/**
 * Single message for every failure (shown to the user).
 *
 * @var string
 */
    public const FAILURE_MESSAGE = 'Não foi possível entrar. Verifique os dados ou tente mais tarde.';

/**
 * Login attempt throttle.
 *
 * @var \App\Core\Auth\LoginThrottle
 */
    private LoginThrottle $_throttle;

/**
 * Builds the service.
 *
 * @param \App\Core\Auth\LoginThrottle|null $throttle Login attempt throttle.
 */
    public function __construct(?LoginThrottle $throttle = null) {
        $this->_throttle = $throttle ?? new LoginThrottle();
    }

/**
 * Tries to log in on the current tenant.
 *
 * @param string $email Email as typed.
 * @param string $password Password.
 * @param string $ip Request IP.
 * @return \Nata\ORM\Entity|null The user, or null (always the same response on any failure).
 */
    public function login(string $email, string $password, string $ip): ?Entity {
        $tenantId = TenantContext::id();
        $scope = 'tenant-' . $tenantId;
        $emailHmac = Secrets::hmac(Email::normalize($email));

        $blocked = $this->_throttle->isBlocked($scope, $emailHmac, $ip);
        $user = $blocked ? null : TableRegistry::get('Auth.Users')->activeByEmail($email);
        $hash = $user?->password_hash;
        $hasValidHash = is_string($hash) && $hash !== '';

        // Always verifies a hash (real or dummy): the time does not depend on there being an account.
        $passwordMatches = password_verify($password, $hasValidHash ? $hash : self::DUMMY_HASH);

        if ($blocked || !$hasValidHash || !$passwordMatches) {
            $failureReason = match (true) {
                $blocked => 'blocked',
                $user === null => 'no_account',
                !$hasValidHash => 'no_password',
                default => 'wrong_password',
            };
            if (!$blocked) {
                $this->_throttle->recordFailure($scope, $emailHmac, $ip);
            }
            AuditLogger::event('auth.login_failed', Actor::anonymous(), $tenantId, 'Login failure', [
                'email_hmac' => $emailHmac,
                'reason' => $failureReason,
            ], $ip, false);

            return null;
        }

        $this->_throttle->clearEmail($scope, $emailHmac);
        $changes = ['last_login_at' => (new Time())->timezone('UTC')->format('Y-m-d H:i:s')];
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $changes['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        TableRegistry::get('Auth.Users')->updateAll($changes, ['id' => $user->id]);

        AuditLogger::event('auth.login', Actor::user($user), $tenantId, 'Login', [], $ip);

        return $user;
    }

/**
 * Records the logout of the authenticated user (if any). The controller ends
 * the session (Auth::logout()).
 *
 * @param \Nata\ORM\Entity|null $user Authenticated user.
 * @param string $ip Request IP.
 * @return void
 */
    public function logout(?Entity $user, string $ip): void {
        if ($user !== null) {
            AuditLogger::event('auth.logout', Actor::user($user), TenantContext::id(), 'Logout', [], $ip);
        }
    }

}
