<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Command;

use App\Command\RetentionPurge;
use App\Core\Files\FileStorage;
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
            $this->_issue(1, 'unconfirmed', $old);
            $this->_issue(2, 'unconfirmed', gmdate('Y-m-d H:i:s', time() - 86400));
            $this->_issue(3, 'open', $old);
            $source = tempnam(sys_get_temp_dir(), 'foto');
            file_put_contents($source, 'foto');
            $file = FileStorage::storePrivate($source, 'foto.jpg', 'issues', 'image/jpeg');
            unlink($source);
            $issue = TableRegistry::get('Issues.Issues')->find()->where(['Issues.number' => 1])->first();
            TableRegistry::get('Issues.IssuePhotos')->save(['issue_id' => (int)$issue->id, 'file_id' => (int)$file->id]);

            return FileStorage::absolutePath($file);
        });
        $this->withTenant($other, fn () => $this->_issue(1, 'unconfirmed', $old));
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
 * Creates an issue in the current tenant, with its creation date.
 *
 * @param int $number Number.
 * @param string $status Status.
 * @param string $created Creation date (UTC).
 * @return void
 */
    private function _issue(int $number, string $status, string $created): void {
        $table = TableRegistry::get('Issues.Issues');
        $issue = $table->save([
            'number' => $number,
            'category' => 'roads',
            'description' => 'Teste.',
            'address' => 'Rua de Teste',
            'reporter_name' => 'Teste',
            'reporter_email' => 'teste@exemplo.test',
            'status' => $status,
            'token_hash' => hash('sha256', random_bytes(16)),
        ]);
        $table->updateAll(['created' => $created], ['id' => (int)$issue->id]);
    }

}
