<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Files\FileStorage;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Private files (only through the controller, with tenant and permission) and public
 * files (public directory separated per tenant).
 */
class FilesTest extends HttpTestCase {

/**
 * Test category whose access the test server allows (policy registered only in
 * tests/Http/router.php).
 *
 * @var string
 */
    private const ALLOWED_CATEGORY = 'test-allowed';

/**
 * Temporary source file.
 *
 * @var string
 */
    private string $_sourceFile;

/**
 * Creates the source file.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_sourceFile = TMP . 'source-' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents($this->_sourceFile, '%PDF-1.4 conteúdo de teste');
    }

/**
 * Removes the source file.
 *
 * @return void
 */
    protected function tearDown(): void {
        @unlink($this->_sourceFile);
        parent::tearDown();
    }

/**
 * A private file stays outside the public directory, with a UUID name, in its
 * tenant's directory.
 *
 * @return void
 */
    public function testPrivateFileStaysOutsideThePublicDirectoryWithUuidName(): void {
        $tenant = $this->createTenant('ficheiros-a');
        $file = $this->withTenant($tenant, fn () => FileStorage::storePrivate($this->_sourceFile, 'Atestado de residência.pdf', 'atestados'));

        $path = FileStorage::absolutePath($file);
        $this->assertFileExists($path);
        $this->assertStringStartsWith(FileStorage::privateDir() . $tenant->id . DS . 'atestados' . DS, $path);
        $this->assertStringNotContainsString(DS . 'public' . DS, $path);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', basename($path));
        $this->assertSame('Atestado de residência.pdf', $file->name);
    }

/**
 * A file of tenant A requested from the host of tenant B gives 404; on the host of
 * A, with permission, it is served.
 *
 * @return void
 */
    public function testFileFromAnotherTenantGives404(): void {
        $tenantA = $this->createTenant('ficheiros-a');
        $this->createTenant('ficheiros-b');
        $file = $this->withTenant($tenantA, fn () => FileStorage::storePrivate($this->_sourceFile, 'anexo.pdf', self::ALLOWED_CATEGORY));

        $this->get('ficheiros-b.localhost', '/ficheiros/' . $file->uuid);
        $this->assertSame(404, $this->statusCode(), 'A file from another tenant should give 404.');
        $this->assertStringNotContainsString('anexo.pdf', $this->body());

        $this->get('ficheiros-a.localhost', '/ficheiros/' . $file->uuid);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame('private, no-store', $this->header('Cache-Control'));
        $this->assertSame('%PDF-1.4 conteúdo de teste', $this->body());
    }

/**
 * Without a policy for the category, access is refused (404, without revealing that it exists).
 *
 * @return void
 */
    public function testWithoutPolicyGives404(): void {
        $tenant = $this->createTenant('sem-politica');
        $file = $this->withTenant($tenant, fn () => FileStorage::storePrivate($this->_sourceFile, 'anexo.pdf', 'category-without-policy'));

        $this->assertSame(404, $this->get('sem-politica.localhost', '/ficheiros/' . $file->uuid)['status']);
    }

/**
 * A public file goes to public/tenants/{tenant_id}/; the path is the URL.
 *
 * @return void
 */
    public function testPublicFileStaysInTheTenantPublicDirectory(): void {
        $tenant = $this->createTenant('publico');
        $file = $this->withTenant($tenant, fn () => FileStorage::storePublic($this->_sourceFile, 'imagem.pdf', 'news'));

        $this->assertMatchesRegularExpression('#^tenants/' . $tenant->id . '/news/[0-9a-f-]{36}\.pdf$#', $file->path);
        $this->assertFileExists(FileStorage::publicDir() . str_replace('/', DS, $file->path));
    }

/**
 * The record says where the bytes are and what they are: the store, the
 * key, the original name, the sha256, the size of an image, the metadata
 * and the record the file belongs to.
 *
 * @return void
 */
    public function testRecordDescribesTheStoredFile(): void {
        $tenant = $this->createTenant('registo');
        $image = TMP . 'image-' . bin2hex(random_bytes(4)) . '.png';
        $canvas = imagecreatetruecolor(30, 20);
        imagepng($canvas, $image);
        $file = $this->withTenant($tenant, function () use ($image, $tenant) {
            return FileStorage::storePublic($image, 'praça.png', 'news', null, [
                'attachedTo' => $tenant,
                'association' => 'Cover',
                'metadata' => ['alt' => 'A praça'],
                'ownerId' => 7,
            ]);
        });
        $hash = hash_file('sha256', $image);
        @unlink($image);

        $this->assertSame(FileStorage::PUBLIC, $file->store);
        $this->assertSame('praça.png', $file->name);
        $this->assertSame($hash, $file->hash);
        $this->assertSame(30, (int)$file->width);
        $this->assertSame(20, (int)$file->height);
        $this->assertSame('Tenancy.Tenants', $file->attached_to_model, 'The registry name, as the polymorphic associations of NataPHP save it.');
        $this->assertSame('Cover', $file->attached_to_association);
        $this->assertSame((int)$tenant->id, (int)$file->attached_to_id);
        $this->assertSame('Users', $file->owner_model);
        $this->assertSame(7, (int)$file->owner_id);
        $stored = $this->withTenant($tenant, fn () => FileStorage::publicFile((string)$file->path));
        $metadata = is_array($stored->metadata) ? $stored->metadata : json_decode((string)$stored->metadata, true);
        $this->assertSame(['alt' => 'A praça'], $metadata);
        $this->assertSame('/' . $file->path, FileStorage::url((string)$file->path));
    }

/**
 * The bytes go only when no other record has the same store and key.
 *
 * @return void
 */
    public function testBytesStayWhileAnotherRecordUsesThem(): void {
        $tenant = $this->createTenant('partilhado');
        [$first, $path] = $this->withTenant($tenant, function () {
            $first = FileStorage::storePrivate($this->_sourceFile, 'a.pdf', 'documents');
            $copy = TableRegistry::get('Files.Files')->save([
                'uuid' => FileStorage::uuid(),
                'store' => $first->store,
                'category' => 'documents',
                'name' => 'b.pdf',
                'mime' => 'application/pdf',
                'size' => (int)$first->size,
                'path' => $first->path,
            ]);
            FileStorage::delete($first);

            return [$copy, FileStorage::absolutePath($copy)];
        });
        $this->assertFileExists($path, 'Another record still uses the bytes.');

        $this->withTenant($tenant, fn () => FileStorage::delete($first));
        $this->assertFileDoesNotExist($path);
    }

/**
 * With an object storage configured, the public address is its public host
 * (the key stays the same).
 *
 * @return void
 */
    public function testPublicAddressOfAnObjectStorage(): void {
        $previous = Configure::read('Files.stores');
        Configure::write('Files.stores', ['public' => ['adapter' => 'CloudflareR2', 'bucket' => 'b', 'host' => 'https://ficheiros.example/'], 'private' => ['adapter' => 'CloudflareR2', 'bucket' => 'p']]);
        try {
            $this->assertSame('https://ficheiros.example/tenants/3/news/x.jpg', FileStorage::url('tenants/3/news/x.jpg'));
            $this->assertSame('https://ficheiros.example/tenants/3/news/x.jpg', FileStorage::absoluteUrl('tenants/3/news/x.jpg', 'https://vale.example'));
            $this->assertFalse(FileStorage::isLocal(FileStorage::PRIVATE));
        } finally {
            Configure::write('Files.stores', $previous);
        }
        $this->assertSame('https://vale.example/tenants/3/news/x.jpg', FileStorage::absoluteUrl('tenants/3/news/x.jpg', 'https://vale.example'));
        $this->assertTrue(FileStorage::isLocal(FileStorage::PRIVATE));
    }

}
