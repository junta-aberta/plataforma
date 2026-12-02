<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Command;

use App\Command\Seed;
use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Features\Features;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;

/**
 * The demo seed (seeds/vale-exemplo/seed.json) creates the freguesia with its
 * accounts, the signatory of the atestados, issues and atestado requests.
 */
class SeedTest extends DatabaseTestCase {

/**
 * The versioned seed loads completely.
 *
 * @return void
 */
    public function testValeExemploSeed(): void {
        $io = new Io(new Output('php://memory'), new Output('php://memory'));
        $exitCode = (new Seed())->execute(new Arguments([], [], ['file']), $io);
        $this->assertSame(0, $exitCode);

        $tenant = TableRegistry::get('Tenancy.Tenants')->activeBySlug('vale-exemplo');
        $this->assertNotNull($tenant);
        $this->withTenant($tenant, function () {
            $this->assertSame(4, TableRegistry::get('Issues.Issues')->find()->count());
            $this->assertSame(2, TableRegistry::get('Atestados.AtestadoRequests')->find()->count());
            $this->assertSame(3, TableRegistry::get('Documents.Documents')->find('published')->count());
            $this->assertSame(7, TableRegistry::get('Orgaos.OrgaoMembers')->find()->count());
            $this->assertSame(2, TableRegistry::get('Requests.ContactRequests')->find()->count());
            $this->assertSame(3, TableRegistry::get('Highlights.Highlights')->find('published')->count());
            $this->assertSame(7, TableRegistry::get('Streets.Streets')->find()->count());
            $this->assertSame(3, TableRegistry::get('Directory.DirectoryEntries')->find('published')->andWhere(['DirectoryEntries.on_home' => 1])->count());
            $this->assertSame('Maria Exemplo', Features::config('atestados')['signatory_name']);

            $president = TableRegistry::get('Auth.Users')->find()->where(['Users.email' => 'presidente@vale-exemplo.example'])->first();
            $this->assertNotNull($president);
            $this->assertNull($president->password_hash);
            $this->assertSame([Roles::JUNTA_ADMIN], Roles::forUser((int)$president->id));
            $this->assertTrue(Permissions::has((int)$president->id, 'atestados', 'manage'));

            $request = TableRegistry::get('Atestados.AtestadoRequests')->find()->first();
            $fregues = TableRegistry::get('Auth.Users')->find()->where(['Users.email' => 'ana.fregues@exemplo.example'])->first();
            $this->assertSame((int)$fregues->id, (int)$request->user_id);
        });
    }

}
