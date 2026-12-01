<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Features\Features;
use App\Core\Tenancy\TenantCreator;
use InvalidArgumentException;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;

/**
 * Creating tenants: validation, features, opening hours (JSON), audit and colour warnings.
 */
class TenantCreatorTest extends DatabaseTestCase {

/**
 * Creates the tenant with opening hours, features and contrast warnings, and records it in the audit_log.
 *
 * @return void
 */
    public function testCreatesTenant(): void {
        $created = TenantCreator::create([
            'slug' => 'Vale-Exemplo',
            'name' => 'Freguesia de Vale Exemplo',
            'domain' => 'Vale-Exemplo.localhost',
            'primary_color' => '#1D5C4A',
            'secondary_color' => '#b4632a',
            'opening_hours' => [['days' => 'Segunda a sexta', 'hours' => '9h00–17h30']],
        ], ['news', 'events'], GlobalAuthorization::forConsole(new ConsoleCommand()));

        $tenant = TableRegistry::get('Tenancy.Tenants')->get($created['tenant']->id);
        $this->assertSame('vale-exemplo', $tenant->slug);
        $this->assertSame('vale-exemplo.localhost', $tenant->domain);
        $this->assertSame('#1d5c4a', $tenant->primary_color);
        $this->assertSame([['days' => 'Segunda a sexta', 'hours' => '9h00–17h30']], $tenant->openingHoursLines());

        $states = $this->withTenant($tenant, fn () => Features::map());
        $this->assertTrue($states['news']);
        $this->assertTrue($states['events']);
        $this->assertFalse($states['atestados']);

        $this->assertNotEmpty($created['warnings'], 'The secondary colour needs adjusting and must produce a warning.');
        $this->assertSame(1, (int)self::_connection()->fetchOne("SELECT COUNT(*) FROM audit_log WHERE action = 'tenancy.tenant_created' AND tenant_id = ?", [$tenant->id]));
    }

/**
 * A feature's configuration is stored and read back as an array.
 *
 * @return void
 */
    public function testFeatureConfig(): void {
        $tenant = $this->createTenant('config');
        $this->withTenant($tenant, fn () => Features::set('news', true, ['per_page' => 12, 'title' => 'Últimas']));
        Features::clearCache();

        // MySQL reorders the keys of JSON objects: compare without order.
        $this->assertEquals(['per_page' => 12, 'title' => 'Últimas'], $this->withTenant($tenant, fn () => Features::config('news')));
    }

/**
 * Invalid slug, domain and colours, and a repeated slug, are refused.
 *
 * @return void
 */
    public function testInvalidDataIsRefused(): void {
        $this->createTenant('existente');
        $authorization = GlobalAuthorization::forConsole(new ConsoleCommand());
        $validData = ['slug' => 'nova', 'name' => 'Freguesia Nova', 'domain' => 'nova.localhost'];

        foreach ([
            ['slug' => 'com espaços'],
            ['domain' => 'sem-ponto'],
            ['primary_color' => 'vermelho'],
            ['slug' => 'existente'],
            ['name' => ''],
        ] as $invalidData) {
            try {
                TenantCreator::create($invalidData + $validData, [], $authorization);
                $this->fail('It should refuse: ' . json_encode($invalidData));
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

}
