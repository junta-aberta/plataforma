<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Command;

use App\Command\Seed;
use App\Core\Admin\Attention;
use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Calendar\BusinessDays;
use App\Core\Content\Minutes;
use App\Core\Features\Features;
use App\Core\Files\FileStorage;
use App\Core\Home\FeaturedContent;
use App\Core\Home\HomeLinks;
use App\Core\Home\HomeTasks;
use App\Core\Home\UpcomingDays;
use App\Core\Inbox\Inbox;
use App\Core\Tenancy\DemoReset;
use DateTimeImmutable;
use DateTimeZone;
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
        $this->withTenant($tenant, function () use ($tenant) {
            // A special day of the junta in the next week: the notice of the home page, whenever it is seeded.
            $this->assertNotEmpty($tenant->openingHours()->upcomingSpecialDays(7));
            $this->assertSame(4, TableRegistry::get('Issues.Issues')->find()->count());
            $this->assertSame(12, TableRegistry::get('Services.Services')->find('published')->count());
            $this->assertSame(5, TableRegistry::get('Services.Services')->find()->where(['Services.issues_document' => 1])->count());
            $this->assertSame(6, TableRegistry::get('Services.ServiceRequests')->find()->count());
            $this->assertSame(20, TableRegistry::get('Inbox.InboxItems')->find()->count());
            // The inbox shows every status and deadline, whenever it is seeded.
            $inboxItems = TableRegistry::get('Inbox.InboxItems')->find()->toArray();
            $statuses = array_unique(array_map(fn ($item) => (string)$item->status, $inboxItems));
            sort($statuses);
            $this->assertSame(['done', 'forwarded', 'in_progress', 'new', 'rejected', 'waiting'], $statuses);
            $today = new DateTimeImmutable(BusinessDays::today());
            $dueDays = array_map(fn ($item) => $item->due_on === null ? null : (int)$today->diff(new DateTimeImmutable(substr((string)$item->due_on, 0, 10)))->format('%r%a'), $inboxItems);
            foreach ([-3, 0, 1, null] as $days) {
                $this->assertContains($days, $dueDays, sprintf('A request due in %s days.', var_export($days, true)));
            }
            $this->assertNotEmpty(array_filter($inboxItems, fn ($item) => $item->assignee_id !== null), 'A request with someone dealing with it.');
            $this->assertNotEmpty(array_filter($inboxItems, fn ($item) => $item->assignee_id === null && $item->status === 'new'), 'A request nobody took yet.');
            $types = array_values(array_unique(array_map(fn ($item) => (string)$item->type, $inboxItems)));
            sort($types);
            $this->assertSame(['allotments', 'issues', 'markets', 'requests', 'services'], $types);
            $weekAgo = gmdate('Y-m-d H:i:s', time() - 7 * 86400);
            $this->assertNotEmpty(array_filter($inboxItems, fn ($item) => $item->closed_at !== null && (string)$item->closed_at >= $weekAgo), 'A request closed this week.');
            $this->assertSame(4, TableRegistry::get('Documents.Documents')->find('published')->count());
            $this->assertSame(1, TableRegistry::get('Documents.Documents')->find()->where(['Documents.published_at IS' => null])->count(), 'A document still being prepared.');
            $this->assertSame(1, TableRegistry::get('Documents.Documents')->find()->where(['Documents.published_at >' => gmdate('Y-m-d H:i:s')])->count(), 'A scheduled document.');
            // The minutes are only in the meetings (each one in a single place).
            $this->assertSame(0, TableRegistry::get('Documents.Documents')->find()->where(['Documents.category' => 'minutes'])->count());
            $this->assertCount(2, Minutes::ownedMinutes());
            $this->assertSame([], Minutes::unattached());
            $this->assertSame(7, TableRegistry::get('Orgaos.OrgaoMembers')->find()->count());
            $this->assertTrue((bool)TableRegistry::get('Orgaos.OfficeTerms')->current()->president_message_on_home, 'The message of the president on the home page.');
            $this->assertSame(3, TableRegistry::get('Requests.ContactRequests')->find()->count());
            $this->assertSame(6, TableRegistry::get('Highlights.Highlights')->find('published')->count());
            $this->assertSame(7, TableRegistry::get('Streets.Streets')->find()->count());
            $this->assertSame(10, TableRegistry::get('Cemetery.CemeteryPlots')->find()->count());
            $this->assertSame(1, TableRegistry::get('Cemetery.CemeteryConcessions')->find('ending', ['from' => gmdate('Y-m-d'), 'until' => gmdate('Y-m-d', time() + 90 * 86400)])->count());
            $this->assertSame(1, TableRegistry::get('Cemetery.CemeteryBurials')->find()->where(['CemeteryBurials.removal_kind' => 'exhumation'])->count());
            $this->assertSame(2, TableRegistry::get('Markets.Markets')->find('published')->count());
            $this->assertSame(3, TableRegistry::get('Markets.MarketDates')->find('upcoming')->count());
            $this->assertSame(10, TableRegistry::get('Markets.MarketStalls')->find()->count());
            $this->assertSame(12, TableRegistry::get('Allotments.AllotmentPlots')->find()->count());
            $this->assertSame(3, TableRegistry::get('Giveaways.GiveawayItems')->find('published')->count());
            $withGallery = array_filter(TableRegistry::get('News.NewsItems')->find('published')->toArray(), fn ($item) => $item->galleryPhotos() !== []);
            $this->assertCount(3, $withGallery, 'Three news items show a gallery besides their cover.');
            $this->assertSame(2, TableRegistry::get('Gallery.GalleryAlbums')->find('published')->count());
            $photos = [];
            foreach (TableRegistry::get('Gallery.GalleryAlbums')->find('published')->toArray() as $album) {
                $photos = array_merge($photos, $album->allPhotos());
            }
            $this->assertCount(10, $photos);
            foreach ($photos as $photo) {
                $this->assertNotEmpty($photo->description, 'Every photo of the demonstration is described.');
                $this->assertNotEmpty($photo->width, 'The photos have their size (and their copies).');
            }
            $this->assertSame(4, TableRegistry::get('Inventory.InventoryItems')->find()->count());
            $this->assertSame(4, TableRegistry::get('Inventory.InventoryEvents')->find()->count());
            $this->assertSame(2, TableRegistry::get('Outages.Outages')->find('current')->count());
            $this->assertCount(1, TableRegistry::get('Pharmacies.PharmacyShifts')->at(new DateTimeImmutable()), 'A pharmacy on duty now.');
            // Meetings: the next public one for the home page, a cancelled one, minutes on the site.
            $this->assertNotNull(TableRegistry::get('Meetings.Meetings')->nextPublic(), 'A public meeting coming up.');
            $this->assertSame(2, TableRegistry::get('Meetings.Meetings')->find('upcoming')->count());
            $this->assertSame(1, TableRegistry::get('Meetings.Meetings')->find()->where(['Meetings.cancelled' => 1])->count());
            $this->assertSame(2, TableRegistry::get('Meetings.MeetingFiles')->find()->where(['MeetingFiles.kind' => 'minutes'])->count());
            // Activity: every category, more than one month, some with a photo.
            $activity = TableRegistry::get('Activity.ActivityEntries')->find('published')->toArray();
            $this->assertCount(7, $activity);
            $this->assertEqualsCanonicalizing(['cleaning', 'events', 'support', 'works'], array_values(array_unique(array_map(fn ($entry) => (string)$entry->category, $activity))));
            $this->assertGreaterThanOrEqual(2, count(array_unique(array_map(fn ($entry) => $entry->month(), $activity))));
            $this->assertCount(3, array_filter($activity, fn ($entry) => $entry->cover() !== null && !$entry->lacksImageDescription()));
            $this->assertSame(6, TableRegistry::get('Directory.DirectoryEntries')->find('published')->andWhere(['DirectoryEntries.on_home' => 1, 'DirectoryEntries.category !=' => 'public_services'])->count(), 'Useful contacts.');
            $this->assertSame(5, TableRegistry::get('Directory.DirectoryEntries')->find('published')->andWhere(['DirectoryEntries.on_home' => 1, 'DirectoryEntries.category' => 'public_services'])->count(), 'Public services online.');
            $this->assertSame(3, TableRegistry::get('Directory.DirectoryEntries')->find('published')->andWhere(['DirectoryEntries.category' => 'business'])->count(), 'Local businesses.');

            // The management shows every state of the contents, whenever it is seeded.
            $newsItems = TableRegistry::get('News.NewsItems')->find()->toArray();
            $now = gmdate('Y-m-d H:i:s');
            $this->assertNotEmpty(array_filter($newsItems, fn ($item) => $item->status === 'published' && (string)$item->published_at > $now), 'A scheduled news item.');
            foreach (['draft', 'pending', 'private'] as $status) {
                $this->assertNotEmpty(array_filter($newsItems, fn ($item) => $item->status === $status && $item->trashed_at === null), 'A news item ' . $status . '.');
            }
            $this->assertNotEmpty(array_filter($newsItems, fn ($item) => $item->trashed_at !== null), 'A news item in the trash.');
            $this->assertSame(1, TableRegistry::get('Outages.Outages')->find()->where(['Outages.review' => 'pending'])->count(), 'An E-REDES outage waiting for approval.');
            $this->assertSame(3, TableRegistry::get('Allotments.AllotmentApplications')->find()->where(['AllotmentApplications.plot_id IS NOT' => null])->count(), 'Plots given.');
            $kinds = [];
            foreach (Attention::groups(0) as $group) {
                foreach ($group['rows'] as $row) {
                    $kinds[] = $row['kind'];
                }
            }
            $this->assertSame(2, count(array_keys($kinds, 'Aviso a sair do site', true)), 'Two notices leaving the site this week.');
            foreach (['Documento em rascunho', 'Notícia para rever', 'Reunião sem ata no site'] as $kind) {
                $this->assertContains($kind, $kinds);
            }

            // The demonstration shows every part of the home page, whenever it is seeded.
            $news = TableRegistry::get('News.NewsItems')->find('published')->toArray();
            $this->assertGreaterThanOrEqual(6, count($news));
            $this->assertSame(3, count(array_filter($news, fn ($item) => $item->cover() !== null && (string)$item->cover()->description !== '')), 'Three news items with a described cover.');
            $featured = FeaturedContent::current();
            $this->assertStringStartsWith('highlights:', (string)$featured['key'], 'A highlight in the «Destaque».');
            $this->assertTrue($featured['row']->hasLargeImage(), 'With a photo good for it.');
            $this->assertNotNull($featured['more'], '«Mais destaques (N)».');
            $this->assertContains('Contactos úteis', array_column(HomeLinks::forCurrentTenant(), 'label'));
            $upcoming = UpcomingDays::forCurrentTenant(5);
            $this->assertCount(5, $upcoming);
            $this->assertEqualsCanonicalizing(['event', 'notice', 'service'], array_values(array_unique(array_column($upcoming, 'kind'))));
            $urgent = TableRegistry::get('Notices.Notices')->find('current')->andWhere(['Notices.urgent' => 1])->first();
            $this->assertNotNull($urgent, 'An urgent notice in force.');
            $this->assertGreaterThan(gmdate('Y-m-d H:i:s'), (string)$urgent->occurs_from, 'It happens in the coming days.');
            $this->assertSame('Composição do agregado familiar, residência, situação económica e mais 2.', HomeTasks::forCurrentTenant()[0]['description']);
            // One row of tasks (the demo has every module), and the whole
            // catalog as the link below them, never as a fifth card.
            $this->assertSame(['Pedir um atestado', 'Marcar atendimento', 'Reportar uma ocorrência', 'Contactar a junta'], array_column(HomeTasks::forCurrentTenant(), 'label'));
            $this->assertCount(HomeTasks::LIMIT, HomeTasks::forCurrentTenant());
            $this->assertSame(['label' => 'Ver todos os serviços da junta', 'url' => '/servicos'], HomeTasks::overview());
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

/**
 * --replace recreates the demonstration (same id, new domain, the accounts
 * with their ids and the passwords already set, so that a logged-in session
 * survives, no duplicated content) and refuses a real freguesia.
 *
 * @return void
 */
    public function testReplaceDemonstration(): void {
        $io = new Io(new Output('php://memory'), new Output('php://memory'));
        $this->assertSame(0, (new Seed())->execute(new Arguments([], [], ['file']), $io));
        $tenants = TableRegistry::get('Tenancy.Tenants');
        $tenant = $tenants->activeBySlug('vale-exemplo');
        $this->assertTrue((bool)$tenant->demo);
        $hash = password_hash('palavra-passe-de-teste', PASSWORD_DEFAULT);
        $accountIds = $this->withTenant($tenant, function () use ($hash) {
            TableRegistry::get('Auth.Users')->updateAll(['password_hash' => $hash], ['email' => 'presidente@vale-exemplo.example']);

            return $this->_accountIds();
        });
        $this->assertNotEmpty($accountIds);
        // A style and a cover chosen in the management go back to those of the seed.
        $tenants->updateAll(['site_theme' => 'dark', 'cover_path' => null, 'cover_alt' => 'Outra capa', 'cover_width' => 1400], ['id' => (int)$tenant->id]);

        $filesBefore = DemoReset::files((int)$tenant->id);
        $this->assertNotEmpty($filesBefore);

        $replace = new Arguments([], ['replace' => true, 'domain' => 'demo.junta-aberta.test'], ['file']);
        $this->assertSame(0, (new Seed())->execute($replace, $io));

        $replaced = $tenants->activeBySlug('vale-exemplo');
        $this->assertSame((int)$tenant->id, (int)$replaced->id);
        $this->assertSame('demo.junta-aberta.test', $replaced->domain);
        $this->assertNotEmpty($replaced->coat_of_arms_path);
        $this->assertSame('light', $replaced->site_theme);
        $this->assertNull($replaced->cover_caption, 'The demo cover is an illustration: its description is only the alternative text.');
        $this->assertStringStartsWith('tenants/' . $tenant->id . '/cover/', (string)$replaced->cover_path);
        $this->assertFileExists(FileStorage::publicDir() . str_replace('/', DS, (string)$replaced->cover_path));
        $this->assertStringStartsWith('Ilustração de Vale Exemplo', (string)$replaced->cover_alt);
        $this->assertSame(1920, (int)$replaced->cover_width);
        $this->assertSame(55, (int)$replaced->cover_focus_y);
        $filesAfter = DemoReset::files((int)$tenant->id);
        $this->assertNotEmpty($filesAfter, 'The new files.');
        $this->assertSame([], array_intersect($filesBefore, $filesAfter), 'The old files are deleted after the commit.');
        $this->withTenant($replaced, function () use ($hash, $accountIds) {
            $this->assertSame($accountIds, $this->_accountIds(), 'The accounts keep their ids.');
            $this->assertSame(4, TableRegistry::get('Issues.Issues')->find()->count());
            $this->assertSame(20, TableRegistry::get('Inbox.InboxItems')->find()->count());
            $president = TableRegistry::get('Auth.Users')->find()->where(['Users.email' => 'presidente@vale-exemplo.example'])->first();
            $this->assertSame($hash, $president->password_hash);
            $this->assertSame([Roles::JUNTA_ADMIN], Roles::forUser((int)$president->id));
        });

        $tenants->updateAll(['demo' => 0], ['id' => $tenant->id]);
        $this->assertSame(1, (new Seed())->execute($replace, $io));
        $this->withTenant($tenants->activeBySlug('vale-exemplo'), function () {
            $this->assertSame(4, TableRegistry::get('Issues.Issues')->find()->count(), 'A real freguesia is never wiped.');
        });
    }

/**
 * A --replace that fails halfway (here, after creating every other record and
 * file) leaves the demonstration exactly as it was: rows, tenant and files.
 *
 * @return void
 */
    public function testFailedReplaceLeavesTheDemonstration(): void {
        $io = new Io(new Output('php://memory'), new Output('php://memory'));
        $this->assertSame(0, (new Seed())->execute(new Arguments([], [], ['file']), $io));
        $tenants = TableRegistry::get('Tenancy.Tenants');
        $tenant = $tenants->activeBySlug('vale-exemplo');
        $counts = fn () => $this->withTenant($tenant, fn () => [
            TableRegistry::get('News.NewsItems')->find()->count(),
            TableRegistry::get('Issues.Issues')->find()->count(),
            TableRegistry::get('Inbox.InboxItems')->find()->count(),
            TableRegistry::get('Auth.Users')->find()->count(),
        ]);
        $countsBefore = $counts();
        $filesBefore = DemoReset::files((int)$tenant->id);

        // The same seed with an unknown content type at the end: it fails after everything else.
        $seed = json_decode((string)file_get_contents(ROOT . 'seeds' . DS . 'vale-exemplo' . DS . 'seed.json'), true);
        $seed['content']['unknown_type'] = [['title' => 'Falha a meio']];
        $file = ROOT . 'seeds' . DS . 'vale-exemplo' . DS . 'seed-test-' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($file, json_encode($seed));
        try {
            $replace = new Arguments([$file], ['replace' => true, 'domain' => 'outro.junta-aberta.test'], ['file']);
            $this->assertSame(1, (new Seed())->execute($replace, $io));
        } finally {
            unlink($file);
        }

        $kept = $tenants->activeBySlug('vale-exemplo');
        $this->assertSame((string)$tenant->domain, (string)$kept->domain);
        $this->assertSame((string)$tenant->coat_of_arms_path, (string)$kept->coat_of_arms_path);
        $this->assertSame($countsBefore, $counts());
        $this->assertSame($filesBefore, DemoReset::files((int)$tenant->id), 'Old files kept, new ones removed.');
    }

/**
 * Every image of the seeds has its origin and licence in seeds/assets/ORIGEM.md.
 *
 * @return void
 */
    public function testImagesHaveTheirOrigin(): void {
        $origin = (string)file_get_contents(ROOT . 'seeds' . DS . 'assets' . DS . 'ORIGEM.md');
        $images = glob(ROOT . 'seeds' . DS . 'assets' . DS . '*.{png,jpg,jpeg,webp}', GLOB_BRACE);
        $this->assertNotEmpty($images);
        foreach ($images as $image) {
            $this->assertStringContainsString('`' . basename($image) . '`', $origin, basename($image) . ' without its origin.');
        }
    }

/**
 * Relative dates of a seed become moments in UTC, from Lisbon time.
 *
 * @return void
 */
    public function testRelativeDates(): void {
        $record = Seed::resolveDates(['title' => '@junta no evento', 'starts_at' => '@tomorrow 09:00', 'ends_at' => '2026-01-01 10:00:00']);
        $expected = (new DateTimeImmutable('tomorrow 09:00', new DateTimeZone('Europe/Lisbon')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $this->assertSame($expected, $record['starts_at']);
        $this->assertSame('@junta no evento', $record['title'], 'Only the date columns.');
        $this->assertSame('2026-01-01 10:00:00', $record['ends_at']);
    }

/**
 * Ids of the accounts of the current tenant, by email.
 *
 * @return array<string, int>
 */
    private function _accountIds(): array {
        $ids = [];
        foreach (TableRegistry::get('Auth.Users')->find()->select(['Users.id', 'Users.email']) as $user) {
            $ids[(string)$user->email] = (int)$user->id;
        }
        ksort($ids);

        return $ids;
    }

}
