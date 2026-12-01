<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use Nata\Cache\RateLimiter;
use Nata\Core\Configure;

/**
 * Limit on FAILED login attempts, per (scope, email) and per (scope, IP).
 *
 * Only failures count: many staff members and fregueses behind the same IP (the
 * junta's network) logging in successfully are never blocked. The email only
 * enters as an HMAC, and it is counted for any email, whether it has an account
 * or not, so that blocking does not reveal which emails have an account.
 */
class LoginThrottle {

/**
 * NataPHP limiter (cache 'rate_limit').
 *
 * @var \Nata\Cache\RateLimiter
 */
    private RateLimiter $_limiter;

/**
 * Builds the throttle.
 *
 * @param \Nata\Cache\RateLimiter|null $limiter Limiter (by default, cache 'rate_limit').
 */
    public function __construct(?RateLimiter $limiter = null) {
        $this->_limiter = $limiter ?? new RateLimiter('rate_limit');
    }

/**
 * Whether the recent failures have already reached the limit for the email or the IP.
 *
 * @param string $scope 'tenant-<id>' or 'platform'.
 * @param string $emailHmac HMAC of the normalized email.
 * @param string $ip Request IP.
 * @return bool
 */
    public function isBlocked(string $scope, string $emailHmac, string $ip): bool {
        $windowSeconds = (int)Configure::read('Login.windowSeconds');

        return $this->_limiter->remaining($this->_emailBucket($scope, $emailHmac), (int)Configure::read('Login.failuresPerEmail'), $windowSeconds) === 0
            || $this->_limiter->remaining($this->_ipBucket($scope, $ip), (int)Configure::read('Login.failuresPerIp'), $windowSeconds) === 0;
    }

/**
 * Records a failed attempt.
 *
 * @param string $scope 'tenant-<id>' or 'platform'.
 * @param string $emailHmac HMAC of the normalized email.
 * @param string $ip Request IP.
 * @return void
 */
    public function recordFailure(string $scope, string $emailHmac, string $ip): void {
        $windowSeconds = (int)Configure::read('Login.windowSeconds');
        $this->_limiter->hit($this->_emailBucket($scope, $emailHmac), (int)Configure::read('Login.failuresPerEmail'), $windowSeconds);
        $this->_limiter->hit($this->_ipBucket($scope, $ip), (int)Configure::read('Login.failuresPerIp'), $windowSeconds);
    }

/**
 * Forgets the email's failures after a successful login (the IP's failures stay:
 * they belong to other people or to an attack).
 *
 * @param string $scope 'tenant-<id>' or 'platform'.
 * @param string $emailHmac HMAC of the normalized email.
 * @return void
 */
    public function clearEmail(string $scope, string $emailHmac): void {
        $this->_limiter->reset($this->_emailBucket($scope, $emailHmac));
    }

/**
 * Bucket for an email's failures.
 *
 * @param string $scope Scope.
 * @param string $emailHmac HMAC of the email.
 * @return string
 */
    private function _emailBucket(string $scope, string $emailHmac): string {
        return 'login_' . $scope . '_email_' . $emailHmac;
    }

/**
 * Bucket for an IP's failures.
 *
 * @param string $scope Scope.
 * @param string $ip IP.
 * @return string
 */
    private function _ipBucket(string $scope, string $ip): string {
        return 'login_' . $scope . '_ip_' . hash('sha256', $ip);
    }

}
