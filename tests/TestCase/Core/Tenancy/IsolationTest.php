<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Core\Tenancy\Exception\InvalidTenantSchemaException;
use App\Core\Tenancy\Exception\MissingTenantContextException;
use App\Core\Tenancy\Exception\TenantViolationException;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantScopedQuery;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Nata\ORM\TableRegistry;
use RecordNotFoundException;
use TestCase\DatabaseTestCase;
use TestCase\Fixture\Model\Table\TestBadUnique;
use TestCase\Fixture\Model\Table\TestChildren;
use TestCase\Fixture\Model\Table\TestNullableTenant;
use TestCase\Fixture\Model\Table\TestParents;

/**
 * Isolation between tenants: reads, counts, updates and deletes never cross tenants.
 */
class IsolationTest extends DatabaseTestCase {

/**
 * Tenant A.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenantA;

/**
 * Tenant B.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenantB;

/**
 * Ids of the news items created in each tenant: ['a' => [...], 'b' => [...]].
 *
 * @var array<string, array<int, int>>
 */
    private array $_ids = [];

/**
 * Two tenants with news items in each.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenantA = $this->createTenant('alfa');
        $this->_tenantB = $this->createTenant('beta');

        foreach (['a' => $this->_tenantA, 'b' => $this->_tenantB] as $key => $tenant) {
            $this->_ids[$key] = $this->withTenant($tenant, function () use ($key) {
                $ids = [];
                foreach ([1, 2, 3] as $number) {
                    $newsItem = $this->_newsItems()->save([
                        'title' => sprintf('Notícia %s%d', $key, $number),
                        'slug' => 'noticia-' . $number,
                    ]);
                    $ids[] = (int)$newsItem->id;
                }

                return $ids;
            });
        }
    }

/**
 * find() only returns the records of the current tenant.
 *
 * @return void
 */
    public function testFindOnlyReturnsTheCurrentTenant(): void {
        $newsItems = $this->withTenant($this->_tenantA, fn () => $this->_newsItems()->find()->order(['NewsItems.id' => 'ASC'])->toArray());
        $titles = array_map(fn ($newsItem) => $newsItem->title, $newsItems);

        $this->assertSame(['Notícia a1', 'Notícia a2', 'Notícia a3'], array_values($titles));
    }

/**
 * count() and exists() only count the current tenant.
 *
 * @return void
 */
    public function testCountsOnlyOfTheCurrentTenant(): void {
        $this->withTenant($this->_tenantB, function () {
            $this->assertSame(3, $this->_newsItems()->find()->count());
            $this->assertFalse($this->_newsItems()->exists(['NewsItems.id' => $this->_ids['a'][0]]));
            $this->assertTrue($this->_newsItems()->exists(['NewsItems.id' => $this->_ids['b'][0]]));
        });
    }

/**
 * get() of a record of another tenant fails as not found.
 *
 * @return void
 */
    public function testGetFromAnotherTenantDoesNotFind(): void {
        $this->expectException(RecordNotFoundException::class);
        $this->withTenant($this->_tenantB, fn () => $this->_newsItems()->get($this->_ids['a'][0]));
    }

/**
 * save() with the PK of a record of another tenant is refused and changes nothing.
 *
 * @return void
 */
    public function testSaveWithPkOfAnotherTenantIsRefused(): void {
        try {
            $this->withTenant($this->_tenantB, fn () => $this->_newsItems()->save([
                'id' => $this->_ids['a'][0],
                'title' => 'Sequestrada',
            ]));
            $this->fail('It should have refused.');
        } catch (TenantViolationException $exception) {
            $this->assertStringContainsString('another tenant', $exception->getMessage());
        }

        $title = $this->withTenant($this->_tenantA, fn () => $this->_newsItems()->get($this->_ids['a'][0])->title);
        $this->assertSame('Notícia a1', $title);
    }

/**
 * save() with the tenant_id of another tenant is refused.
 *
 * @return void
 */
    public function testSaveWithForeignTenantIdIsRefused(): void {
        $this->expectException(TenantViolationException::class);
        $this->withTenant($this->_tenantB, fn () => $this->_newsItems()->save([
            'tenant_id' => $this->_tenantA->id,
            'title' => 'Intrusa',
            'slug' => 'intrusa',
        ]));
    }

/**
 * Changing the tenant_id of an existing record is refused.
 *
 * @return void
 */
    public function testChangingTenantIdIsRefused(): void {
        $this->expectException(TenantViolationException::class);
        $this->withTenant($this->_tenantA, function () {
            $newsItem = $this->_newsItems()->get($this->_ids['a'][0]);
            $newsItem->set('tenant_id', $this->_tenantB->id);
            $this->_newsItems()->save($newsItem);
        });
    }

/**
 * An insert receives the tenant_id from the context.
 *
 * @return void
 */
    public function testInsertReceivesTheTenantFromTheContext(): void {
        $newsItem = $this->withTenant($this->_tenantB, fn () => $this->_newsItems()->save(['title' => 'Nova', 'slug' => 'nova']));

        $this->assertSame((int)$this->_tenantB->id, (int)$newsItem->tenant_id);
        $this->assertSame((int)$this->_tenantB->id, (int)self::_connection()->fetchOne('SELECT tenant_id FROM news_items WHERE id = ?', [$newsItem->id]));
    }

/**
 * The same slug may exist in different tenants (UNIQUE starts with tenant_id).
 *
 * @return void
 */
    public function testUniqueIsPerTenant(): void {
        $newsItem = $this->withTenant($this->_tenantB, fn () => $this->_newsItems()->save(['title' => 'Outra', 'slug' => 'noticia-9']));
        $sameSlug = $this->withTenant($this->_tenantA, fn () => $this->_newsItems()->save(['title' => 'Mesmo slug', 'slug' => 'noticia-9']));

        $this->assertNotSame((int)$newsItem->id, (int)$sameSlug->id);
        $this->assertSame('Outra', self::_connection()->fetchOne('SELECT title FROM news_items WHERE id = ?', [$newsItem->id]));
    }

/**
 * updateAll() only changes the current tenant.
 *
 * @return void
 */
    public function testUpdateAllOnlyChangesTheCurrentTenant(): void {
        $changed = $this->withTenant($this->_tenantA, fn () => $this->_newsItems()->updateAll(['summary' => 'alterado'], ['id >' => 0]));

        $this->assertSame(3, $changed);
        $this->assertSame(0, (int)self::_connection()->fetchOne("SELECT COUNT(*) FROM news_items WHERE tenant_id = ? AND summary = 'alterado'", [$this->_tenantB->id]));
    }

/**
 * updateAll() cannot move records to another tenant (change tenant_id).
 *
 * @return void
 */
    public function testUpdateAllDoesNotChangeTenantId(): void {
        try {
            $this->withTenant($this->_tenantA, fn () => $this->_newsItems()->updateAll(['tenant_id' => $this->_tenantB->id], ['id >' => 0]));
            $this->fail('It should have refused.');
        } catch (TenantViolationException $exception) {
            $this->assertStringContainsString('tenant_id', $exception->getMessage());
        }

        $this->assertSame(3, (int)self::_connection()->fetchOne('SELECT COUNT(*) FROM news_items WHERE tenant_id = ?', [$this->_tenantA->id]));
    }

/**
 * Saving an existing entity of the own tenant still works.
 *
 * @return void
 */
    public function testSavingAnEntityOfTheOwnTenant(): void {
        $this->withTenant($this->_tenantA, function () {
            $this->_newsItems()->save(['id' => $this->_ids['a'][1], 'title' => 'Editada']);
            $this->assertSame('Editada', $this->_newsItems()->get($this->_ids['a'][1])->title);
        });
    }

/**
 * updateAll() with the id of another tenant changes nothing.
 *
 * @return void
 */
    public function testUpdateAllWithForeignIdChangesNothing(): void {
        $changed = $this->withTenant($this->_tenantB, fn () => $this->_newsItems()->updateAll(['title' => 'x'], ['id' => $this->_ids['a'][0]]));

        $this->assertSame(0, $changed);
        $this->assertSame('Notícia a1', self::_connection()->fetchOne('SELECT title FROM news_items WHERE id = ?', [$this->_ids['a'][0]]));
    }

/**
 * delete() of an entity of another tenant deletes nothing.
 *
 * @return void
 */
    public function testDeleteFromAnotherTenantDeletesNothing(): void {
        $deleted = $this->withTenant($this->_tenantB, fn () => $this->_newsItems()->delete(['id' => $this->_ids['a'][0]]));

        $this->assertFalse($deleted);
        $this->assertSame(1, (int)self::_connection()->fetchOne('SELECT COUNT(*) FROM news_items WHERE id = ?', [$this->_ids['a'][0]]));
    }

/**
 * deleteAll() only deletes the current tenant.
 *
 * @return void
 */
    public function testDeleteAllOnlyDeletesTheCurrentTenant(): void {
        $deleted = $this->withTenant($this->_tenantA, fn () => $this->_newsItems()->deleteAll(['id >' => 0]));

        $this->assertSame(3, $deleted);
        $this->assertSame(3, (int)self::_connection()->fetchOne('SELECT COUNT(*) FROM news_items WHERE tenant_id = ?', [$this->_tenantB->id]));
    }

/**
 * Associations (contain) only bring records of the current tenant, and the composite
 * FK prevents relations between tenants in the database itself.
 *
 * @return void
 */
    public function testAssociationsDoNotCrossTenants(): void {
        $parentA = $this->withTenant($this->_tenantA, function () {
            $parent = TableRegistry::get(TestParents::class)->save(['name' => 'Pai A']);
            TableRegistry::get(TestChildren::class)->save(['test_parent_id' => $parent->id, 'name' => 'Filho A']);

            return $parent;
        });
        $this->withTenant($this->_tenantB, function () {
            $parent = TableRegistry::get(TestParents::class)->save(['name' => 'Pai B']);
            TableRegistry::get(TestChildren::class)->save(['test_parent_id' => $parent->id, 'name' => 'Filho B']);
        });

        $parents = $this->withTenant($this->_tenantA, fn () => TableRegistry::get(TestParents::class)->find()->contain(['TestChildren'])->toArray());
        $this->assertCount(1, $parents);
        $this->assertSame('Pai A', $parents[0]->name);
        $childNames = [];
        foreach ($parents[0]->test_children as $child) {
            $childNames[] = $child->name;
        }
        $this->assertSame(['Filho A'], $childNames);

        $children = $this->withTenant($this->_tenantA, fn () => TableRegistry::get(TestChildren::class)->find()->contain(['TestParents'])->toArray());
        $this->assertCount(1, $children);
        $this->assertSame('Pai A', $children[0]->test_parent->name);

        // A child in tenant B pointing to the parent of A: the composite FK refuses it.
        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->withTenant($this->_tenantB, fn () => TableRegistry::get(TestChildren::class)->save(['test_parent_id' => $parentA->id, 'name' => 'Intruso']));
    }

/**
 * Without a tenant set, no query on a domain table runs.
 *
 * @return void
 */
    public function testWithoutTenantFailsClosed(): void {
        $operations = [
            'find' => fn () => $this->_newsItems()->find()->toArray(),
            'count' => fn () => $this->_newsItems()->find()->count(),
            'save' => fn () => $this->_newsItems()->save(['title' => 'x', 'slug' => 'x']),
            'updateAll' => fn () => $this->_newsItems()->updateAll(['title' => 'x'], ['id >' => 0]),
            'deleteAll' => fn () => $this->_newsItems()->deleteAll(['id >' => 0]),
        ];
        foreach ($operations as $operationName => $operation) {
            try {
                $operation();
                $this->fail($operationName . ' should have failed without a tenant.');
            } catch (MissingTenantContextException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
        $this->assertSame(6, (int)self::_connection()->fetchOne('SELECT COUNT(*) FROM news_items'));
    }

/**
 * The tenant condition appears only once, even with the SQL generated several times,
 * with clones (count) and with pagination.
 *
 * @return void
 */
    public function testTenantConditionIsIdempotent(): void {
        $this->withTenant($this->_tenantA, function () {
            $query = $this->_newsItems()->find()->where(['NewsItems.title LIKE' => 'Notícia%']);
            $query->sql();
            $query->sql();
            $this->assertSame(1, substr_count($query->sql(), 'tenant_id'));

            $clone = clone $query;
            $this->assertSame(1, substr_count($clone->sql(), 'tenant_id'));

            $this->assertSame(3, $query->count());
            $this->assertSame(1, substr_count($query->sql(), 'tenant_id'));

            $page = $this->_newsItems()->find()->order(['NewsItems.id' => 'ASC'])->page(2, 2);
            $this->assertSame(3, $page->count());
            $this->assertCount(1, $page->toArray());
            $this->assertSame(1, substr_count($page->sql(), 'tenant_id'));
        });
    }

/**
 * where() after the SQL was generated keeps the condition, once (where() adds).
 *
 * @return void
 */
    public function testWhereAfterSqlKeepsTheConditionOnce(): void {
        $this->withTenant($this->_tenantA, function () {
            $query = $this->_newsItems()->find();
            $query->sql();
            $query->where(['NewsItems.id >' => 0]);

            $this->assertSame(1, substr_count($query->sql(), 'tenant_id'));
            $this->assertSame(3, $query->count());
        });
    }

/**
 * clearWhere() on a query already scoped (e.g. a clone after count()) removes the
 * condition, and it is applied again: the query never runs across tenants.
 *
 * @return void
 */
    public function testClearWhereAfterSqlReappliesTheCondition(): void {
        $this->withTenant($this->_tenantA, function () {
            $query = $this->_newsItems()->find()->where(['NewsItems.id <' => 0]);
            $this->assertSame(0, $query->count());

            $clone = clone $query;
            $clone->clearWhere();

            $this->assertSame(1, substr_count($clone->sql(), 'tenant_id'));
            $this->assertSame(3, $clone->count());
        });
    }

/**
 * Domain subqueries have their own condition, once.
 *
 * @return void
 */
    public function testSubqueryHasItsOwnCondition(): void {
        $this->withTenant($this->_tenantB, function () {
            $subquery = $this->_newsItems()->find()->select(['NewsItems.id']);
            $query = $this->_newsItems()->find()->where(['NewsItems.id IN' => $subquery]);
            $sql = $query->sql();

            $this->assertSame(2, substr_count($sql, 'tenant_id'));
            $this->assertSame(3, $query->count());
        });
    }

/**
 * The get() cache has the tenant in the key: with the same key in both tenants, one
 * never receives the cached record of the other.
 *
 * @return void
 */
    public function testGetCacheIsPerTenant(): void {
        $id = $this->_ids['a'][0];
        // With the key generated by the core and with the same explicit key in both tenants.
        foreach ([['cache' => 'default'], ['cache' => 'default', 'key' => 'news_item_' . $id]] as $options) {
            $title = $this->withTenant($this->_tenantA, fn () => $this->_newsItems()->get($id, $options)->title);
            $this->assertSame('Notícia a1', $title);

            try {
                $this->withTenant($this->_tenantB, fn () => $this->_newsItems()->get($id, $options));
                $this->fail('Tenant B received the record of A from the cache: ' . json_encode($options));
            } catch (RecordNotFoundException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

/**
 * Raw SQL, UPSERT and truncate are refused.
 *
 * @return void
 */
    public function testOperationsWithoutScopingAreRefused(): void {
        $this->withTenant($this->_tenantA, function () {
            foreach ([
                'execute' => fn () => $this->_newsItems()->query()->execute('SELECT * FROM news_items'),
                'upsert' => fn () => $this->_newsItems()->query()->upsert('news_items'),
                'truncate' => fn () => $this->_newsItems()->truncate(),
                'from' => fn () => $this->_newsItems()->query()->from('tenants'),
            ] as $operationName => $operation) {
                try {
                    $operation();
                    $this->fail($operationName . ' should be refused.');
                } catch (TenantViolationException $exception) {
                    $this->assertNotEmpty($exception->getMessage());
                }
            }
        });
        $this->assertSame(6, (int)self::_connection()->fetchOne('SELECT COUNT(*) FROM news_items'));
    }

/**
 * Domain tables always return scoped queries.
 *
 * @return void
 */
    public function testQueriesAreScoped(): void {
        $this->assertInstanceOf(TenantScopedQuery::class, $this->_newsItems()->find());
        $this->assertInstanceOf(TenantScopedQuery::class, $this->_newsItems()->query());
    }

/**
 * A UNIQUE key that does not start with tenant_id or a tenant_id that accepts NULL
 * stop the table from working.
 *
 * @return void
 */
    public function testInvalidSchemaIsRefused(): void {
        foreach ([TestBadUnique::class => 'must start with tenant_id', TestNullableTenant::class => 'NOT NULL'] as $className => $message) {
            try {
                $this->withTenant($this->_tenantA, fn () => TableRegistry::get($className)->find()->toArray());
                $this->fail($className . ' should be refused.');
            } catch (InvalidTenantSchemaException $exception) {
                $this->assertStringContainsString($message, $exception->getMessage());
            }
        }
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
