<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Tenancy\Exception\TenantViolationException;
use App\Core\Tenancy\TenantContext;
use Error;
use LogicException;
use Nata\ORM\TableRegistry;
use RuntimeException;
use TestCase\DatabaseTestCase;

/**
 * Disabling the scoping and acting on another tenant: only with a GlobalAuthorization,
 * always recorded in the audit_log.
 */
class GlobalAdministrationTest extends DatabaseTestCase {

/**
 * withoutScoping reads every tenant and records the action and the operations.
 *
 * @return void
 */
    public function testWithoutScopingIsRecordedInTheAuditLog(): void {
        $tenantA = $this->createTenant('admin-a');
        $tenantB = $this->createTenant('admin-b');
        $this->withTenant($tenantA, fn () => $this->_newsItems()->save(['title' => 'A', 'slug' => 'a']));
        $this->withTenant($tenantB, fn () => $this->_newsItems()->save(['title' => 'B', 'slug' => 'b']));

        $total = TenantContext::withoutScoping($this->_authorization(), 'Global count for the report', fn () => $this->_newsItems()->find()->count());
        $this->assertSame(2, $total);
        $this->assertFalse(TenantContext::isScopingDisabled());

        $entry = self::_connection()->fetchAssociative('SELECT * FROM audit_log ORDER BY id DESC LIMIT 1');
        $this->assertSame('tenancy.without_scoping', $entry['action']);
        $this->assertSame(GlobalAuthorization::CONSOLE, $entry['actor_type']);
        $this->assertSame(ConsoleCommand::class, $entry['actor_id']);
        $this->assertSame('Global count for the report', $entry['reason']);
        $this->assertNull($entry['tenant_id']);
        $this->assertSame(1, (int)$entry['success']);
        $this->assertSame(['select news_items'], json_decode($entry['operations'], true));
    }

/**
 * runAs acts on a specific tenant, with scoping, and is recorded.
 *
 * @return void
 */
    public function testRunAsIsRecordedInTheAuditLog(): void {
        $tenantA = $this->createTenant('como-a');
        $tenantB = $this->createTenant('como-b');
        $this->withTenant($tenantB, fn () => $this->_newsItems()->save(['title' => 'B', 'slug' => 'b']));

        [$countB, $tenantAfter] = $this->withTenant($tenantA, function () use ($tenantB) {
            $count = TenantContext::runAs($tenantB, $this->_authorization(), 'Support for tenant B', fn () => $this->_newsItems()->find()->count());

            return [$count, TenantContext::id()];
        });

        $this->assertSame(1, $countB);
        $this->assertSame((int)$tenantA->id, $tenantAfter, 'After runAs, the previous tenant is restored.');
        $entry = self::_connection()->fetchAssociative('SELECT * FROM audit_log ORDER BY id DESC LIMIT 1');
        $this->assertSame('tenancy.run_as', $entry['action']);
        $this->assertSame((int)$tenantB->id, (int)$entry['tenant_id']);
    }

/**
 * An exception inside the callback is recorded and the previous context is restored.
 *
 * @return void
 */
    public function testErrorInTheCallbackIsRecorded(): void {
        try {
            TenantContext::withoutScoping($this->_authorization(), 'Maintenance', function () {
                throw new RuntimeException('Failed halfway');
            });
            $this->fail('The exception should propagate.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Failed halfway', $exception->getMessage());
        }

        $this->assertFalse(TenantContext::isScopingDisabled());
        $entry = self::_connection()->fetchAssociative('SELECT * FROM audit_log ORDER BY id DESC LIMIT 1');
        $this->assertSame(0, (int)$entry['success']);
        $this->assertStringContainsString('Failed halfway', $entry['error']);
    }

/**
 * Without scoping, an insert into a domain table still requires tenant_id.
 *
 * @return void
 */
    public function testWithoutScopingInsertRequiresTenantId(): void {
        $tenant = $this->createTenant('insert-global');

        try {
            TenantContext::withoutScoping($this->_authorization(), 'Import', fn () => $this->_newsItems()->save(['title' => 'x', 'slug' => 'x']));
            $this->fail('It should require tenant_id.');
        } catch (TenantViolationException $exception) {
            $this->assertStringContainsString('tenant_id', $exception->getMessage());
        }

        $newsItem = TenantContext::withoutScoping($this->_authorization(), 'Import', fn () => $this->_newsItems()->save(['tenant_id' => $tenant->id, 'title' => 'x', 'slug' => 'x']));
        $this->assertSame((int)$tenant->id, (int)$newsItem->tenant_id);
    }

/**
 * Without a reason, global administration is refused before running.
 *
 * @return void
 */
    public function testWithoutReasonIsRefused(): void {
        $this->expectException(LogicException::class);
        TenantContext::withoutScoping($this->_authorization(), '  ', fn () => null);
    }

/**
 * GlobalAuthorization cannot be created directly.
 *
 * @return void
 */
    public function testAuthorizationCannotBeCreatedDirectly(): void {
        $this->expectException(Error::class);
        new GlobalAuthorization('console', 'x');
    }

/**
 * Console authorization for the tests.
 *
 * @return \App\Core\Auth\GlobalAuthorization
 */
    private function _authorization(): GlobalAuthorization {
        return GlobalAuthorization::forConsole(new ConsoleCommand());
    }

/**
 * News items table.
 *
 * @return \Domain\News\Model\Table\NewsItems
 */
    private function _newsItems() {
        return TableRegistry::get('News.NewsItems');
    }

}
