<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Platform;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Auth\Email;
use App\Core\Auth\LoginService;
use App\Core\Auth\LoginThrottle;
use App\Core\Auth\Middleware\TenantSession;
use App\Core\Auth\Secrets;
use LogicException;
use Nata\Core\Configure;
use Nata\Http\Session;
use Nata\I18n\Time;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Login of the platform administrators (dedicated host), with mandatory 2FA.
 *
 * 1. Email and password, with the same protections as the tenant login (equal
 *    time with and without an account, limit on failures per email and per IP).
 * 2. TOTP code (or recovery code), in a step with limited validity and a limited
 *    number of attempts. Without 2FA configured, setting it up is mandatory before
 *    any access.
 * 3. Only then does the controller open the session with NataPHP's Auth component
 *    (Auth::setUser(), sessionKey SESSION_KEY) and call recordSecondFactor(),
 *    which marks the session as having passed the second factor.
 * authenticated() (and so GlobalAuthorization::forPlatformAdmin()) requires both
 * the Auth user and that marker: a session with an Auth user and no second
 * factor is not authenticated.
 *
 * Every key lives under 'Platform' in the session (TenantSession::PLATFORM_KEY).
 */
class PlatformLogin {

/**
 * Password accepted, waiting for the 2FA code.
 *
 * @var string
 */
    public const PENDING_2FA = 'pending_2fa';

/**
 * Password accepted, 2FA still to be set up.
 *
 * @var string
 */
    public const SETUP_2FA = 'setup_2fa';

/**
 * Session key of the Auth component in the platform area (its sessionKey).
 *
 * @var string
 */
    public const SESSION_KEY = 'Platform.Admin';

/**
 * Key of the second-factor marker: the id of the administrator who passed it.
 *
 * @var string
 */
    public const SECOND_FACTOR_KEY = 'Platform.second_factor';

/**
 * Key of the administrator who has just passed the second factor, waiting for
 * the controller to open the session (recordSecondFactor()).
 *
 * @var string
 */
    public const VERIFIED_KEY = 'Platform.verified_admin_id';

/**
 * Key of the pending login step (password accepted, 2FA in progress).
 *
 * @var string
 */
    public const PENDING_KEY = 'Platform.Pending';

/**
 * Key of the session start instant.
 *
 * @var string
 */
    public const STARTED_KEY = 'Platform.started';

/**
 * Key of the last activity instant.
 *
 * @var string
 */
    public const ACTIVITY_KEY = 'Platform.activity';

/**
 * Number of recovery codes.
 *
 * @var int
 */
    public const RECOVERY_CODES = 10;

/**
 * Login attempt throttle.
 *
 * @var \App\Core\Auth\LoginThrottle
 */
    private LoginThrottle $_throttle;

/**
 * TOTP.
 *
 * @var \App\Core\Auth\Platform\Totp
 */
    private Totp $_totp;

/**
 * Builds the service.
 *
 * @param \App\Core\Auth\LoginThrottle|null $throttle Login attempt throttle.
 * @param \App\Core\Auth\Platform\Totp|null $totp TOTP.
 */
    public function __construct(?LoginThrottle $throttle = null, ?Totp $totp = null) {
        $this->_throttle = $throttle ?? new LoginThrottle();
        $this->_totp = $totp ?? new Totp();
    }

/**
 * First step: email and password.
 *
 * The session id is renewed here (protection against session fixation).
 *
 * @param string $email Email as typed.
 * @param string $password Password.
 * @param string $ip Request IP.
 * @param \Nata\Http\Session $session Request session.
 * @return string|null Next step (PENDING_2FA or SETUP_2FA), or null (failure).
 */
    public function login(string $email, string $password, string $ip, Session $session): ?string {
        $emailHmac = Secrets::hmac(Email::normalize($email));
        $blocked = $this->_throttle->isBlocked('platform', $emailHmac, $ip);
        $platformAdmin = $blocked ? null : TableRegistry::get('Auth.PlatformAdmins')->activeByEmail($email);
        $hash = $platformAdmin?->password_hash;
        $hasValidHash = is_string($hash) && $hash !== '';
        $passwordMatches = password_verify($password, $hasValidHash ? $hash : LoginService::DUMMY_HASH);

        if ($blocked || !$hasValidHash || !$passwordMatches) {
            if (!$blocked) {
                $this->_throttle->recordFailure('platform', $emailHmac, $ip);
            }
            AuditLogger::event('auth.login_failed', Actor::anonymous(), null, 'Platform login failure', [
                'email_hmac' => $emailHmac,
                'reason' => $blocked ? 'blocked' : ($platformAdmin === null ? 'no_account' : 'wrong_password'),
                'area' => 'platform',
            ], $ip, false);

            return null;
        }

        $this->_throttle->clearEmail('platform', $emailHmac);
        $step = empty($platformAdmin->totp_confirmed_at) ? self::SETUP_2FA : self::PENDING_2FA;
        $session->destroy();
        $session->renew();
        $session->write(self::PENDING_KEY, [
            'admin_id' => (int)$platformAdmin->id,
            'step' => $step,
            'until' => time() + (int)Configure::read('Login.pending2faSeconds'),
            'attempts' => 0,
        ]);

        return $step;
    }

/**
 * Platform administrator whose password was accepted and whose 2FA step is in
 * progress (not expired).
 *
 * @param \Nata\Http\Session $session Request session.
 * @param string $step PENDING_2FA or SETUP_2FA.
 * @return \Nata\ORM\Entity|null
 */
    public function inStep(Session $session, string $step): ?Entity {
        if ($session->read(self::PENDING_KEY . '.step') !== $step || (int)$session->read(self::PENDING_KEY . '.until') < time()) {
            return null;
        }

        return TableRegistry::get('Auth.PlatformAdmins')->activeById((int)$session->read(self::PENDING_KEY . '.admin_id'));
    }

/**
 * Second step: TOTP code or recovery code.
 *
 * @param string $code Typed code.
 * @param string $ip Request IP.
 * @param \Nata\Http\Session $session Request session.
 * @return bool Whether the code was accepted (the controller then opens the session).
 */
    public function verifyCode(string $code, string $ip, Session $session): bool {
        $platformAdmin = $this->inStep($session, self::PENDING_2FA);
        if ($platformAdmin === null) {
            return false;
        }

        $secret = Secrets::decrypt((string)$platformAdmin->totp_secret);
        $acceptedStep = $this->_totp->validStep($secret, $code);
        $method = 'totp';
        $changes = [];
        if ($acceptedStep !== null && $acceptedStep > (int)$platformAdmin->totp_last_step) {
            $changes['totp_last_step'] = $acceptedStep;
        } else {
            $remainingCodes = $this->_useRecoveryCode($platformAdmin, $code);
            if ($remainingCodes === null) {
                return $this->_failed2fa($platformAdmin, $ip, $session);
            }
            $changes['recovery_codes'] = $remainingCodes;
            $method = 'recovery_code';
        }

        $this->_secondFactorPassed($platformAdmin, $changes, $session, $ip, ['method' => $method]);

        return true;
    }

/**
 * Start of the 2FA setup: new secret (kept encrypted in the session until it is
 * confirmed).
 *
 * @param \Nata\Http\Session $session Request session.
 * @return array{secret: string, uri: string, qr: string}|null Null outside the setup step.
 */
    public function startSetup(Session $session): ?array {
        $platformAdmin = $this->inStep($session, self::SETUP_2FA);
        if ($platformAdmin === null) {
            return null;
        }

        $encrypted = $session->read(self::PENDING_KEY . '.new_secret');
        $secret = is_string($encrypted) ? Secrets::decrypt($encrypted) : $this->_totp->newSecret();
        $session->write(self::PENDING_KEY . '.new_secret', Secrets::encrypt($secret));
        $uri = $this->_totp->uri($secret, (string)$platformAdmin->email);

        return ['secret' => $secret, 'uri' => $uri, 'qr' => $this->_totp->qr($uri)];
    }

/**
 * Confirms the 2FA setup with a code from the new secret.
 *
 * @param string $code Typed code.
 * @param string $ip Request IP.
 * @param \Nata\Http\Session $session Request session.
 * @return array<int, string>|null Recovery codes (shown once), or null. With codes, the controller then opens the session.
 */
    public function confirmSetup(string $code, string $ip, Session $session): ?array {
        $platformAdmin = $this->inStep($session, self::SETUP_2FA);
        $encrypted = $session->read(self::PENDING_KEY . '.new_secret');
        if ($platformAdmin === null || !is_string($encrypted)) {
            return null;
        }

        $secret = Secrets::decrypt($encrypted);
        $acceptedStep = $this->_totp->validStep($secret, $code);
        if ($acceptedStep === null) {
            $this->_failed2fa($platformAdmin, $ip, $session);

            return null;
        }

        $recoveryCodes = [];
        for ($index = 0; $index < self::RECOVERY_CODES; $index++) {
            $recoveryCodes[] = implode('-', str_split(strtolower(bin2hex(random_bytes(6))), 4));
        }
        $this->_secondFactorPassed($platformAdmin, [
            'totp_secret' => Secrets::encrypt($secret),
            'totp_confirmed_at' => (new Time())->timezone('UTC')->format('Y-m-d H:i:s'),
            'totp_last_step' => $acceptedStep,
            'recovery_codes' => array_map(fn ($recoveryCode) => hash('sha256', $recoveryCode), $recoveryCodes),
        ], $session, $ip, ['method' => 'totp', 'setup' => true]);
        AuditLogger::event('auth.2fa_configured', Actor::platformAdmin($platformAdmin), null, '2FA configured', [], $ip);

        return $recoveryCodes;
    }

/**
 * Marks the session as having passed the second factor, right after the
 * controller opened it with Auth::setUser($platformAdmin). Only the
 * administrator who has just passed verifyCode() or confirmSetup() in this
 * session, and who is the Auth user, is accepted.
 *
 * @param \Nata\Http\Session $session Request session.
 * @param \Nata\ORM\Entity $platformAdmin Platform administrator.
 * @return void
 * @throws \LogicException Without a second factor just passed by this administrator, or without the Auth user.
 */
    public function recordSecondFactor(Session $session, Entity $platformAdmin): void {
        $adminId = (int)$platformAdmin->id;
        if ((int)$session->read(self::VERIFIED_KEY) !== $adminId || (int)$session->read(self::SESSION_KEY . '.id') !== $adminId) {
            throw new LogicException('The second factor is only recorded right after it was passed, for the Auth user.');
        }
        $now = time();
        $session->delete(self::VERIFIED_KEY);
        $session->write(self::SECOND_FACTOR_KEY, $adminId);
        $session->write(self::STARTED_KEY, $now);
        $session->write(self::ACTIVITY_KEY, $now);
    }

/**
 * Authenticated platform administrator: the Auth user of the session, with the
 * second-factor marker of the same administrator, session not expired, account
 * active. Otherwise null; a session with an Auth user that fails these rules
 * loses the platform data and gets a new id (the controller also calls
 * Auth::logout()).
 *
 * @param \Nata\Http\Session $session Request session.
 * @return \Nata\ORM\Entity|null
 */
    public function authenticated(Session $session): ?Entity {
        $authUserId = (int)$session->read(self::SESSION_KEY . '.id');
        if ($authUserId <= 0) {
            return null;
        }
        $now = time();
        $passedSecondFactor = (int)$session->read(self::SECOND_FACTOR_KEY) === $authUserId;
        $expired = $now - (int)$session->read(self::ACTIVITY_KEY) > (int)Configure::read('Login.idleSeconds')
            || $now - (int)$session->read(self::STARTED_KEY) > (int)Configure::read('Login.maxDurationSeconds');
        $platformAdmin = $passedSecondFactor && !$expired ? TableRegistry::get('Auth.PlatformAdmins')->activeById($authUserId) : null;
        if ($platformAdmin === null) {
            $session->delete(TenantSession::PLATFORM_KEY);
            $session->renew();

            return null;
        }
        $session->write(self::ACTIVITY_KEY, $now);

        return $platformAdmin;
    }

/**
 * Records the logout and forgets the platform data of the session (the
 * controller then calls Auth::logout(), which renews the session id).
 *
 * @param \Nata\Http\Session $session Request session.
 * @param string $ip Request IP.
 * @return void
 */
    public function logout(Session $session, string $ip): void {
        $platformAdmin = $this->authenticated($session);
        if ($platformAdmin !== null) {
            AuditLogger::event('auth.logout', Actor::platformAdmin($platformAdmin), null, 'Platform logout', [], $ip);
        }
        $session->delete(TenantSession::PLATFORM_KEY);
    }

/**
 * Records a passed second factor: saves the changes, audits the login and
 * leaves the administrator waiting for recordSecondFactor().
 *
 * @param \Nata\ORM\Entity $platformAdmin Platform administrator.
 * @param array $changes Changes to save on the platform administrator.
 * @param \Nata\Http\Session $session Request session.
 * @param string $ip Request IP.
 * @param array $details Audit details.
 * @return void
 */
    private function _secondFactorPassed(Entity $platformAdmin, array $changes, Session $session, string $ip, array $details): void {
        $changes['last_login_at'] = (new Time())->timezone('UTC')->format('Y-m-d H:i:s');
        if (isset($changes['recovery_codes'])) {
            $changes['recovery_codes'] = json_encode(array_values($changes['recovery_codes']));
        }
        TableRegistry::get('Auth.PlatformAdmins')->updateAll($changes, ['id' => $platformAdmin->id]);

        $session->delete(self::PENDING_KEY);
        $session->write(self::VERIFIED_KEY, (int)$platformAdmin->id);
        AuditLogger::event('auth.login', Actor::platformAdmin($platformAdmin), null, 'Platform login', $details + ['area' => 'platform'], $ip);
    }

/**
 * Recovery codes left after using $code, or null if $code is not one of them.
 *
 * @param \Nata\ORM\Entity $platformAdmin Platform administrator.
 * @param string $code Typed code.
 * @return array<int, string>|null Remaining hashes.
 */
    private function _useRecoveryCode(Entity $platformAdmin, string $code): ?array {
        $hashes = $platformAdmin->recovery_codes;
        if (is_string($hashes)) {
            $hashes = json_decode($hashes, true);
        }
        $hashes = is_array($hashes) ? $hashes : [];
        $wantedHash = hash('sha256', strtolower(trim($code)));
        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && hash_equals($hash, $wantedHash)) {
                unset($hashes[$index]);

                return array_values($hashes);
            }
        }

        return null;
    }

/**
 * Records a 2FA failure; after Login.attempts2fa failures, ends the step.
 *
 * @param \Nata\ORM\Entity $platformAdmin Platform administrator.
 * @param string $ip Request IP.
 * @param \Nata\Http\Session $session Request session.
 * @return bool Always false.
 */
    private function _failed2fa(Entity $platformAdmin, string $ip, Session $session): bool {
        $attempts = (int)$session->read(self::PENDING_KEY . '.attempts') + 1;
        $session->write(self::PENDING_KEY . '.attempts', $attempts);
        AuditLogger::event('auth.2fa_failed', Actor::platformAdmin($platformAdmin), null, 'Wrong 2FA code', ['attempt' => $attempts], $ip, false);
        if ($attempts >= (int)Configure::read('Login.attempts2fa')) {
            $session->delete(self::PENDING_KEY);
            $session->renew();
        }

        return false;
    }

}
