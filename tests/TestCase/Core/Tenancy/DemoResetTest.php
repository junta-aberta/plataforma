<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Auth\Roles;
use App\Core\Campaigns\CampaignVisits;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\DemoReset;
use LogicException;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;

/**
 * A demonstration freguesia can be wiped (and only a demonstration), without
 * touching any other freguesia; its emails go only to the management accounts.
 */
class DemoResetTest extends DatabaseTestCase {

/**
 * Global authorization of a console command, for the tests.
 *
 * @return \App\Core\Auth\GlobalAuthorization
 */
    private function _authorization(): GlobalAuthorization {
        return GlobalAuthorization::forConsole(new ConsoleCommand());
    }

/**
 * Creates a news item in a tenant.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @return void
 */
    private function _createNews($tenant): void {
        $this->withTenant($tenant, function () {
            TableRegistry::get('News.NewsItems')->save([
                'title' => 'Notícia',
                'slug' => 'noticia',
                'body' => 'Texto.',
                'published_at' => gmdate('Y-m-d H:i:s'),
            ]);
        });
    }

/**
 * Wiping the demonstration leaves the tenant row and the other tenants.
 *
 * @return void
 */
    public function testWipesOnlyTheDemonstration(): void {
        $demo = $this->createTenant('demo', ['demo' => 1]);
        $other = $this->createTenant('other');
        $this->_createNews($demo);
        $this->_createNews($other);
        $this->withTenant($demo, fn () => CampaignVisits::record('flyer-v1', time()));

        $deleted = DemoReset::wipe($demo, $this->_authorization());

        $this->assertSame(1, $deleted['news_items']);
        $this->assertArrayNotHasKey('tenants', $deleted);
        $this->assertArrayNotHasKey('audit_log', $deleted);
        $this->assertArrayNotHasKey('campaign_visits', $deleted, 'The campaign visits (a flyer to the demonstration) survive the nightly reset.');
        $this->assertSame(1, $this->withTenant($demo, fn () => TableRegistry::get('Campaigns.CampaignVisits')->find()->count()));
        $this->assertTrue(TableRegistry::get('Tenancy.Tenants')->exists(['Tenants.id' => $demo->id]));
        $this->assertSame(0, $this->withTenant($demo, fn () => TableRegistry::get('News.NewsItems')->find()->count()));
        $this->assertSame(1, $this->withTenant($other, fn () => TableRegistry::get('News.NewsItems')->find()->count()));
        $this->assertTrue(TableRegistry::get('Audit.AuditLog')->exists(['AuditLog.action' => 'tenancy.demo_wiped', 'AuditLog.tenant_id' => $demo->id]));
    }

/**
 * A real freguesia is refused before anything is deleted.
 *
 * @return void
 */
    public function testRefusesARealFreguesia(): void {
        $real = $this->createTenant('real');
        $this->_createNews($real);

        try {
            DemoReset::wipe($real, $this->_authorization());
            $this->fail('A real freguesia was wiped.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('not a demonstration', $exception->getMessage());
        }
        $this->assertSame(1, $this->withTenant($real, fn () => TableRegistry::get('News.NewsItems')->find()->count()));
    }

/**
 * In a demonstration only the active management accounts receive emails.
 *
 * @return void
 */
    public function testDemonstrationEmailsOnlyToManagement(): void {
        $demo = $this->createTenant('demo', ['demo' => 1, 'email' => 'geral@demo.example']);
        $real = $this->createTenant('real', ['email' => 'geral@real.example']);
        $this->withTenant($demo, function () {
            $users = TableRegistry::get('Auth.Users');
            $staff = $users->save(['email' => 'staff@demo.example', 'name' => 'Funcionária', 'active' => 1]);
            Roles::assign((int)$staff->id, Roles::STAFF, Actor::anonymous());
            $fregues = $users->save(['email' => 'fregues@demo.example', 'name' => 'Freguesa', 'active' => 1]);
            Roles::assign((int)$fregues->id, Roles::FREGUES, Actor::anonymous());

            $this->assertTrue(TenantMail::send(' Staff@Demo.example ', 'Assunto', ['Texto.']));
            $this->assertFalse(TenantMail::send('fregues@demo.example', 'Assunto', ['Texto.']));
            $this->assertFalse(TenantMail::send('desconhecido@exemplo.example', 'Assunto', ['Texto.']));
        });
        $this->withTenant($real, function () {
            $this->assertTrue(TenantMail::send('desconhecido@exemplo.example', 'Assunto', ['Texto.']));
        });
    }

}
