<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Files\FileStorage;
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
        $this->assertSame('Atestado de residência.pdf', $file->original_name);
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

}
