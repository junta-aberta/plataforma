<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Auth;

use App\Core\Auth\Middleware\TenantSession;
use Nata\Core\Configure;
use TestCase\DatabaseTestCase;
use TestCase\MemorySession;

/**
 * Sessions bound to the tenant (or to the platform) where they were created, and a
 * host-only cookie.
 *
 * Uses MemorySession (several independent sessions and a count of renewals); the full
 * HTTP test is in Http\LoginHttpTest.
 */
class TenantSessionTest extends DatabaseTestCase {

/**
 * A session created on vale-exemplo.localhost does not authenticate in another tenant.
 *
 * @return void
 */
    public function testSessionFromAnotherTenantIsDestroyed(): void {
        $valeExemplo = $this->createTenant('vale-exemplo', ['domain' => 'vale-exemplo.localhost']);
        $otherTenant = $this->createTenant('outra');

        $session = new MemorySession();
        $this->withTenant($valeExemplo, function () use ($session) {
            TenantSession::bind($session);
            $session->write('Auth.user_id', 7);
        });
        $this->assertSame((int)$valeExemplo->id, $session->read(TenantSession::KEY));
        $this->assertSame(1, $session->renewals, 'Binding the session renews the id.');

        $this->assertFalse($this->withTenant($valeExemplo, fn () => TenantSession::check($session)));
        $this->assertSame(7, $session->read('Auth.user_id'));

        $this->assertTrue($this->withTenant($otherTenant, fn () => TenantSession::check($session)));
        $this->assertNull($session->read('Auth.user_id'));
        $this->assertNull($session->read(TenantSession::KEY));
    }

/**
 * A session without a tenant (anonymous) is not touched.
 *
 * @return void
 */
    public function testSessionWithoutTenantIsNotTouched(): void {
        $tenant = $this->createTenant('anonima');
        $session = new MemorySession();
        $session->write('Preferences.theme', 'claro');

        $this->assertFalse($this->withTenant($tenant, fn () => TenantSession::check($session)));
        $this->assertSame('claro', $session->read('Preferences.theme'));
    }

/**
 * A platform session on a tenant host, or a tenant session on the platform host, is
 * destroyed.
 *
 * @return void
 */
    public function testSessionsFromAnotherAreaAreDestroyed(): void {
        $tenant = $this->createTenant('area');

        $platformSession = new MemorySession();
        $platformSession->write(TenantSession::PLATFORM_KEY, 1);
        $this->assertTrue($this->withTenant($tenant, fn () => TenantSession::check($platformSession)));

        $tenantSession = new MemorySession();
        $tenantSession->write(TenantSession::KEY, (int)$tenant->id);
        $this->assertTrue(TenantSession::check($tenantSession), 'Without a tenant (platform host), a tenant session is destroyed.');
    }

/**
 * Session cookie: host-only (no Domain), Secure, HttpOnly, SameSite=Lax.
 *
 * @return void
 */
    public function testSessionCookie(): void {
        $configuration = Configure::read('Session');

        $this->assertArrayNotHasKey('cookieDomain', $configuration);
        $this->assertArrayNotHasKey('session.cookie_domain', $configuration['ini']);
        $this->assertSame(1, $configuration['ini']['session.cookie_secure']);
        $this->assertSame(1, $configuration['ini']['session.cookie_httponly']);
        $this->assertSame('Lax', $configuration['ini']['session.cookie_samesite']);
    }

/**
 * Session length: the cookie lasts until the browser is closed (PHP never
 * renews a fixed lifetime, which would end the session at a set hour after
 * the login) and the core's idle limit outlasts the longest login, so only
 * Login.idleSeconds and Login.maxDurationSeconds decide.
 *
 * @return void
 */
    public function testSessionLength(): void {
        $configuration = Configure::read('Session');

        $this->assertSame(0, $configuration['ini']['session.cookie_lifetime']);
        $this->assertArrayNotHasKey('cookieTimeout', $configuration);
        $this->assertGreaterThanOrEqual((int)Configure::read('Login.maxDurationSeconds'), $configuration['timeout'] * 60);
        $this->assertGreaterThan((int)Configure::read('Login.idleSeconds'), $configuration['timeout'] * 60);
    }

}
