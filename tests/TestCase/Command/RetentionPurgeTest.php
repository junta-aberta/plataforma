<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Command;

use App\Command\RetentionPurge;
use App\Core\Files\FileStorage;
use App\Core\Inbox\Inbox;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;

/**
 * retention_purge with the job of the Issues module: the issues never
 * confirmed for more than 7 days go away with their photos (records and
 * files), in every tenant; the recent ones and the confirmed ones stay.
 */
class RetentionPurgeTest extends DatabaseTestCase {

/**
 * Only the old unconfirmed issues are deleted, with their photos.
 *
 * @return void
 */
    public function testDeletesOldUnconfirmedIssues(): void {
        $tenant = $this->createTenant('limpeza');
        $other = $this->createTenant('limpeza-outra');
        $old = gmdate('Y-m-d H:i:s', time() - 8 * 86400);

        $photoPath = $this->withTenant($tenant, function () use ($old) {
            $this->_issue(1, false, $old);
            $this->_issue(2, false, gmdate('Y-m-d H:i:s', time() - 86400));
            $this->_issue(3, true, $old);
            $source = tempnam(sys_get_temp_dir(), 'foto');
            file_put_contents($source, 'foto');
            $file = FileStorage::storePrivate($source, 'foto.jpg', 'issues', 'image/jpeg');
            unlink($source);
            $issue = TableRegistry::get('Issues.Issues')->find()->where(['Issues.number' => 1])->first();
            TableRegistry::get('Issues.IssuePhotos')->save(['issue_id' => (int)$issue->id, 'file_id' => (int)$file->id]);

            return FileStorage::absolutePath($file);
        });
        $this->withTenant($other, fn () => $this->_issue(1, false, $old));
        $this->assertFileExists($photoPath);

        $io = new Io(new Output('php://memory'), new Output('php://memory'));
        $this->assertSame(0, (new RetentionPurge())->execute(new Arguments([], [], []), $io));

        $this->withTenant($tenant, function () {
            $numbers = array_map(fn ($issue) => (int)$issue->number, TableRegistry::get('Issues.Issues')->find()->order(['Issues.number' => 'ASC'])->toArray());
            $this->assertSame([2, 3], $numbers);
            $this->assertSame(0, TableRegistry::get('Issues.IssuePhotos')->find()->count());
            $this->assertSame(0, TableRegistry::get('Files.Files')->find()->count());
        });
        $this->assertFileDoesNotExist($photoPath);
        $this->assertSame(0, $this->withTenant($other, fn () => TableRegistry::get('Issues.Issues')->find()->count()));
    }

/**
 * A service with a retention loses its requests closed longer ago than it,
 * with the inbox's rows; the open ones, the recent ones and those of a
 * service without a retention stay.
 *
 * @return void
 */
    public function testDeletesServiceRequestsAfterTheirRetention(): void {
        $tenant = $this->createTenant('conservacao');
        $this->withTenant($tenant, function () {
            $kept = $this->_service('Mantido', null);
            $expiring = $this->_service('Com prazo', 12);
            $this->_serviceRequest($expiring, 1, 'done', gmdate('Y-m-d H:i:s', strtotime('-13 months')));
            $this->_serviceRequest($expiring, 2, 'done', gmdate('Y-m-d H:i:s', strtotime('-1 month')));
            $this->_serviceRequest($expiring, 3, 'in_progress', null);
            $this->_serviceRequest($kept, 4, 'rejected', gmdate('Y-m-d H:i:s', strtotime('-10 years')));
        });

        $io = new Io(new Output('php://memory'), new Output('php://memory'));
        $this->assertSame(0, (new RetentionPurge())->execute(new Arguments([], [], []), $io));

        $this->withTenant($tenant, function () {
            $numbers = array_map(fn ($request) => (int)$request->number, TableRegistry::get('Services.ServiceRequests')->find()->order(['ServiceRequests.number' => 'ASC'])->toArray());
            $this->assertSame([2, 3, 4], $numbers);
            $this->assertSame(3, TableRegistry::get('Inbox.InboxItems')->find()->count());
        });
    }

/**
 * News in the trash for longer than News.trashDays are deleted with their
 * image; the recent ones in the trash, the others and those of another
 * tenant stay.
 *
 * @return void
 */
    public function testDeletesNewsLongInTheTrash(): void {
        $tenant = $this->createTenant('lixo');
        $other = $this->createTenant('lixo-outra');
        $old = gmdate('Y-m-d H:i:s', time() - 31 * 86400);

        $imagePath = $this->withTenant($tenant, function () use ($old) {
            $source = tempnam(sys_get_temp_dir(), 'img');
            file_put_contents($source, 'imagem');
            $file = FileStorage::storePublic($source, 'imagem.jpg', 'news', 'image/jpeg');
            unlink($source);
            $this->_newsItem('antiga', $old, (string)$file->path);
            $this->_newsItem('recente', gmdate('Y-m-d H:i:s', time() - 86400));
            $this->_newsItem('publicada', null);

            return FileStorage::absolutePath($file);
        });
        $this->withTenant($other, fn () => $this->_newsItem('antiga', $old));
        $this->assertFileExists($imagePath);

        $io = new Io(new Output('php://memory'), new Output('php://memory'));
        $this->assertSame(0, (new RetentionPurge())->execute(new Arguments([], [], []), $io));

        $this->withTenant($tenant, function () {
            $slugs = array_map(fn ($item) => (string)$item->slug, TableRegistry::get('News.NewsItems')->find()->order(['NewsItems.slug' => 'ASC'])->toArray());
            $this->assertSame(['publicada', 'recente'], $slugs);
            $this->assertSame(0, TableRegistry::get('Files.Files')->find()->count());
        });
        $this->assertFileDoesNotExist($imagePath);
        $this->assertSame(0, $this->withTenant($other, fn () => TableRegistry::get('News.NewsItems')->find()->count()));
    }

/**
 * Creates a news item in the current tenant.
 *
 * @param string $slug Slug.
 * @param string|null $trashedAt When it went to the trash (UTC).
 * @param string|null $imagePath Public path of its image.
 * @return void
 */
    private function _newsItem(string $slug, ?string $trashedAt, ?string $imagePath = null): void {
        TableRegistry::get('News.NewsItems')->save([
            'title' => 'Notícia ' . $slug,
            'slug' => $slug,
            'body' => '<p>Teste.</p>',
            'status' => 'published',
            'published_at' => gmdate('Y-m-d H:i:s', time() - 40 * 86400),
            'trashed_at' => $trashedAt,
            'image_path' => $imagePath,
            'image_decorative' => $imagePath !== null ? 1 : 0,
        ]);
    }

/**
 * Creates a service in the current tenant.
 *
 * @param string $title Title.
 * @param int|null $retentionMonths Retention.
 * @return int Id.
 */
    private function _service(string $title, ?int $retentionMonths): int {
        return (int)TableRegistry::get('Services.Services')->save([
            'slug' => strtolower(str_replace(' ', '-', $title)),
            'title' => $title,
            'summary' => 'Teste.',
            'retention_months' => $retentionMonths,
        ])->id;
    }

/**
 * Creates a confirmed service request in the current tenant, with its row in
 * the inbox.
 *
 * @param int $serviceId Service.
 * @param int $number Number.
 * @param string $status Status in the inbox.
 * @param string|null $closedAt When it was closed (UTC).
 * @return void
 */
    private function _serviceRequest(int $serviceId, int $number, string $status, ?string $closedAt): void {
        $request = TableRegistry::get('Services.ServiceRequests')->save([
            'number' => $number,
            'service_id' => $serviceId,
            'name' => 'Teste',
            'email' => 'teste@exemplo.test',
            'answers' => [],
            'confirmed_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $item = Inbox::open('services', (int)$request->id, ['reference' => 'Pedido n.º ' . $number, 'title' => 'Teste', 'name' => 'Teste', 'email' => 'teste@exemplo.test']);
        $item->set(['status' => $status, 'closed_at' => $closedAt]);
        TableRegistry::get('Inbox.InboxItems')->save($item);
    }

/**
 * Creates an issue in the current tenant, with its creation date.
 *
 * @param int $number Number.
 * @param bool $confirmed Whether the reporter confirmed it.
 * @param string $created Creation date (UTC).
 * @return void
 */
    private function _issue(int $number, bool $confirmed, string $created): void {
        $table = TableRegistry::get('Issues.Issues');
        $issue = $table->save([
            'number' => $number,
            'category' => 'roads',
            'description' => 'Teste.',
            'address' => 'Rua de Teste',
            'reporter_name' => 'Teste',
            'reporter_email' => 'teste@exemplo.test',
            'confirmed_at' => $confirmed ? $created : null,
            'token_hash' => hash('sha256', random_bytes(16)),
        ]);
        $table->updateAll(['created' => $created], ['id' => (int)$issue->id]);
    }

}
