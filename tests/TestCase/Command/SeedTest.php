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
use App\Core\Inbox\Inbox;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;

/**
 * The demo seed (seeds/vale-exemplo/seed.json) creates the freguesia with its
 * accounts, the signatory of the documents, issues, the catalog of services
 * (with the atestados) and service requests in the inbox.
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
            $this->assertSame(8, TableRegistry::get('Services.Services')->find('published')->count());
            $this->assertSame(5, TableRegistry::get('Services.Services')->find()->where(['Services.issues_document' => 1])->count());
            $this->assertSame(3, TableRegistry::get('Services.ServiceRequests')->find()->count());
            $this->assertSame(9, TableRegistry::get('Inbox.InboxItems')->find()->count());
            $this->assertSame(3, TableRegistry::get('Documents.Documents')->find('published')->count());
            $this->assertSame(7, TableRegistry::get('Orgaos.OrgaoMembers')->find()->count());
            $this->assertSame(2, TableRegistry::get('Requests.ContactRequests')->find()->count());
            $this->assertSame(3, TableRegistry::get('Highlights.Highlights')->find('published')->count());
            $this->assertSame(7, TableRegistry::get('Streets.Streets')->find()->count());
            $this->assertSame(3, TableRegistry::get('Directory.DirectoryEntries')->find('published')->andWhere(['DirectoryEntries.on_home' => 1])->count());
            $this->assertSame('Maria Exemplo', Features::config('services')['signatory_name']);
            $residence = TableRegistry::get('Services.Services')->find()->where(['Services.slug' => 'atestado-de-residencia'])->first();
            $this->assertSame(['nif', 'morada', 'reside_desde', 'finalidade'], array_map(fn ($field) => $field->field_key, TableRegistry::get('Services.ServiceFields')->ofService((int)$residence->id)));
            $this->assertSame([], $residence->unknownPlaceholders(['nif', 'morada', 'reside_desde', 'finalidade']));

            $president = TableRegistry::get('Auth.Users')->find()->where(['Users.email' => 'presidente@vale-exemplo.example'])->first();
            $this->assertNotNull($president);
            $this->assertNull($president->password_hash);
            $this->assertSame([Roles::JUNTA_ADMIN], Roles::forUser((int)$president->id));
            $this->assertTrue(Permissions::has((int)$president->id, 'services', 'restricted'));

            $request = TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.number' => 1])->first();
            $fregues = TableRegistry::get('Auth.Users')->find()->where(['Users.email' => 'ana.fregues@exemplo.example'])->first();
            $this->assertSame((int)$fregues->id, (int)$request->user_id);
            $this->assertSame((int)$residence->id, (int)$request->service_id);
            $this->assertSame('Rui Fictício', $request->witnessList()[0]['Nome completo']);
            $item = Inbox::forSource('services', (int)$request->id);
            $this->assertSame('/servicos/pedidos/' . $request->id, $item->follow_path);
            $this->assertSame((int)$fregues->id, (int)$item->user_id);
        });
    }

}
