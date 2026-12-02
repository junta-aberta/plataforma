<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Http;

use App\Core\Tenancy\TenantContext;
use Nata\Cache\RateLimiter;

/**
 * Limit of submissions of a public form per visitor (e.g. 5 issues per hour per
 * IP), so that a script cannot fill the tenant's tables nor send emails in bulk.
 *
 * Counts in NataPHP's RateLimiter (cache 'rate_limit'), with keys per tenant
 * and action; the IP only as a hash.
 */
class SubmissionLimit {

/**
 * Limiter.
 *
 * @var \Nata\Cache\RateLimiter
 */
    private RateLimiter $_limiter;

/**
 * Constructor.
 *
 * @param \Nata\Cache\RateLimiter|null $limiter Limiter (tests), or the 'rate_limit' cache.
 */
    public function __construct(?RateLimiter $limiter = null) {
        $this->_limiter = $limiter ?? new RateLimiter('rate_limit');
    }

/**
 * Counts a submission, if there is room for it.
 *
 * @param string $action Action (e.g. 'issues.report').
 * @param string $subject Who submits (an IP, an email HMAC, a user id).
 * @param int $limit Submissions allowed in the window.
 * @param int $windowSeconds Window.
 * @return bool True if the submission is allowed (and was counted).
 */
    public function attempt(string $action, string $subject, int $limit, int $windowSeconds): bool {
        $key = $this->_key($action, $subject);
        if ($this->_limiter->remaining($key, $limit, $windowSeconds) === 0) {
            return false;
        }
        $this->_limiter->hit($key, $limit, $windowSeconds);

        return true;
    }

/**
 * Cache key: tenant, action and a hash of the subject.
 *
 * @param string $action Action.
 * @param string $subject Subject.
 * @return string
 */
    private function _key(string $action, string $subject): string {
        return 'submit_' . TenantContext::id() . '_' . preg_replace('/[^a-z0-9_]/', '_', strtolower($action)) . '_' . hash('sha256', $subject);
    }

}
