<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Core\Cache\TenantCache;
use App\Core\Tenancy\Exception\MissingTenantContextException;
use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantRunner;
use LogicException;
use Nata\ORM\TableRegistry;
use RuntimeException;
use TestCase\DatabaseTestCase;

/**
 * TenantContext, jobs outside the HTTP request and per-tenant cache.
 */
class ContextAndJobsTest extends DatabaseTestCase {

/**
 * The tenant cannot be switched midway without a GlobalAuthorization.
 *
 * @return void
 */
    public function testDoesNotSwitchTenantMidway(): void {
        $tenantA = $this->createTenant('troca-a');
        $tenantB = $this->createTenant('troca-b');

        $this->expectException(LogicException::class);
        $this->withTenant($tenantA, fn () => TenantContext::run($tenantB, fn () => null));
    }

/**
 * The context is clean after an exception.
 *
 * @return void
 */
    public function testContextIsCleanAfterAnException(): void {
        $tenant = $this->createTenant('excecao');
        try {
            $this->withTenant($tenant, function () {
                throw new RuntimeException('failure');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('failure', $exception->getMessage());
        }

        $this->assertFalse(TenantContext::isSet());
        $this->expectException(MissingTenantContextException::class);
        TenantContext::id();
    }

/**
 * Consecutive jobs never inherit the tenant of the previous one, even when it fails.
 *
 * @return void
 */
    public function testJobsDoNotInheritThePreviousTenant(): void {
        $tenantA = $this->createTenant('job-a');
        $tenantB = $this->createTenant('job-b');

        try {
            TenantRunner::run($tenantA, function () {
                TableRegistry::get('News.NewsItems')->save(['title' => 'Job A', 'slug' => 'job-a']);
                throw new RuntimeException('the job of A failed');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('the job of A failed', $exception->getMessage());
        }
        $this->assertFalse(TenantContext::isSet());

        $seenInB = TenantRunner::run($tenantB, fn ($tenant) => [TenantContext::id(), TableRegistry::get('News.NewsItems')->find()->count()]);
        $this->assertSame([(int)$tenantB->id, 0], $seenInB);
        $this->assertFalse(TenantContext::isSet());
    }

/**
 * forEachTenant runs in every active tenant and carries on after a failure.
 *
 * @return void
 */
    public function testForEachTenantCarriesOnAfterAFailure(): void {
        $tenantA = $this->createTenant('cada-a');
        $tenantB = $this->createTenant('cada-b');
        $this->createTenant('cada-inativa', ['active' => 0]);

        $results = TenantRunner::forEachTenant(function ($tenant) use ($tenantA) {
            if ((int)$tenant->id === (int)$tenantA->id) {
                throw new RuntimeException('failure in A');
            }

            return TenantContext::id();
        });

        $this->assertCount(2, $results);
        $this->assertSame('failure in A', $results[0]['error']->getMessage());
        $this->assertSame((int)$tenantB->id, $results[1]['result']);
        $this->assertNull($results[1]['error']);
        $this->assertFalse(TenantContext::isSet());
    }

/**
 * The same cache key holds different values in each tenant.
 *
 * @return void
 */
    public function testCacheIsPerTenant(): void {
        $tenantA = $this->createTenant('cache-a');
        $tenantB = $this->createTenant('cache-b');

        $this->withTenant($tenantA, fn () => TenantCache::write('highlights', 'from A'));
        $this->withTenant($tenantB, fn () => TenantCache::write('highlights', 'from B'));

        $this->assertSame('from A', $this->withTenant($tenantA, fn () => TenantCache::read('highlights')));
        $this->assertSame('from B', $this->withTenant($tenantB, fn () => TenantCache::read('highlights')));
        $this->assertNotSame(
            $this->withTenant($tenantA, fn () => TenantCache::key('highlights')),
            $this->withTenant($tenantB, fn () => TenantCache::key('highlights'))
        );

        $this->expectException(MissingTenantContextException::class);
        TenantCache::read('highlights');
    }

}
