<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\Roles;
use App\Core\Files\FileStorage;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Documents through real requests: created with a file in the management area,
 * listed by category and year, downloaded only while published, the file
 * replaced and deleted with the document.
 */
class DocumentsHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'documentos.localhost';

/**
 * Field prefix of the form.
 *
 * @var string
 */
    private const FORM = 'document__main';

/**
 * Password of the staff account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the documents feature and a logged-in staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('documentos');
        $this->setFeatures($this->_tenant, ['documents' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@documentos.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Create, list, filter, download, replace and delete.
 *
 * @return void
 */
    public function testDocumentLife(): void {
        $this->_login();
        $this->get(self::HOST, '/gestao/documentos/novo');
        $this->assertSame(200, $this->statusCode());

        // A new document needs its file.
        $this->postMultipart(self::HOST, '/gestao/documentos/novo', [self::FORM => $this->_fields('Edital da assembleia', 'edital', '2026-11-20T10:00')]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escolha o ficheiro do documento.', $this->body());

        $this->postMultipart(self::HOST, '/gestao/documentos/novo', [self::FORM => $this->_fields('Edital da assembleia', 'edital', '2026-11-20T10:00')], $this->_pdf('edital.pdf'));
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->postMultipart(self::HOST, '/gestao/documentos/novo', [self::FORM => $this->_fields('Ata de 2025', 'minutes', '2025-03-01T10:00')], $this->_pdf('ata.pdf'));
        $this->postMultipart(self::HOST, '/gestao/documentos/novo', [self::FORM => $this->_fields('Regulamento em preparação', 'regulations', '')], $this->_pdf('rascunho.pdf'));
        $this->assertSame(303, $this->statusCode(), $this->body());

        $edital = $this->_document('Edital da assembleia');
        $draft = $this->_document('Regulamento em preparação');

        // Management list: tabs by state with their counts, filters; the
        // draft on the management home.
        $this->get(self::HOST, '/gestao/documentos');
        $this->assertStringContainsString('aria-current="true">Todos <span class="admin-tab-count">(3)</span>', $this->body());
        $this->assertStringContainsString('>Publicados <span class="admin-tab-count">(2)</span>', $this->body());
        $this->assertStringContainsString('>Rascunhos <span class="admin-tab-count">(1)</span>', $this->body());
        $this->get(self::HOST, '/gestao/documentos?estado=rascunhos');
        $this->assertStringContainsString('Regulamento em preparação', $this->body());
        $this->assertStringNotContainsString('Edital da assembleia', $this->body());
        $this->get(self::HOST, '/gestao/documentos?ano=2025&q=ata');
        $this->assertStringContainsString('Ata de 2025', $this->body());
        $this->assertStringNotContainsString('Edital da assembleia', $this->body());
        $this->assertStringContainsString('>Rascunhos <span class="admin-tab-count">(0)</span>', $this->body(), 'The counts follow the other filters.');
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('1 documento por publicar', $this->body());
        $this->assertStringContainsString('href="/gestao/documentos?estado=rascunhos"', $this->body());
        $editalFile = $this->_file((int)$edital->file_id);
        $draftFile = $this->_file((int)$draft->file_id);

        // Public: published only, by category and year; the draft's file only for the junta.
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, '/documentos');
        $this->assertStringContainsString('Edital da assembleia', $this->body());
        $this->assertStringContainsString('Ata de 2025', $this->body());
        $this->assertStringNotContainsString('Regulamento em preparação', $this->body());
        $this->assertStringContainsString('PDF, 1 KB', $this->body());
        $this->get(self::HOST, '/documentos?categoria=edital');
        $this->assertStringContainsString('Edital da assembleia', $this->body());
        $this->assertStringNotContainsString('Ata de 2025', $this->body());
        $this->get(self::HOST, '/documentos?ano=2025');
        $this->assertStringNotContainsString('Edital da assembleia', $this->body());
        $this->assertStringContainsString('Ata de 2025', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('id="home-documents"', $this->body());

        $this->get(self::HOST, '/ficheiros/' . $editalFile->uuid);
        $this->assertSame(200, $this->statusCode());
        $this->get(self::HOST, '/ficheiros/' . $draftFile->uuid);
        $this->assertSame(404, $this->statusCode());
        $this->_login();
        $this->get(self::HOST, '/ficheiros/' . $draftFile->uuid);
        $this->assertSame(200, $this->statusCode());

        // Replacing the file deletes the old one; deleting the document deletes its file.
        $oldPath = FileStorage::absolutePath($editalFile);
        $this->get(self::HOST, '/gestao/documentos/' . $edital->id . '/editar');
        $this->assertStringContainsString('edital.pdf', $this->body());
        $this->postMultipart(self::HOST, '/gestao/documentos/' . $edital->id . '/editar', [self::FORM => $this->_fields('Edital da assembleia', 'edital', '2026-11-20T10:00')], $this->_pdf('edital-corrigido.pdf'));
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertFileDoesNotExist($oldPath);
        $newFile = $this->_file((int)$this->_document('Edital da assembleia')->file_id);
        $this->assertSame('edital-corrigido.pdf', $newFile->original_name);

        $this->post(self::HOST, '/gestao/documentos/' . $edital->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertFileDoesNotExist(FileStorage::absolutePath($newFile));
        $this->assertNull($this->withTenant($this->_tenant, fn () => TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$newFile->id])->first()));
    }

/**
 * Only PDF and office files.
 *
 * @return void
 */
    public function testRefusesOtherFiles(): void {
        $this->_login();
        $this->get(self::HOST, '/gestao/documentos/novo');
        $this->postMultipart(self::HOST, '/gestao/documentos/novo', [self::FORM => $this->_fields('Página', 'other', '')], [
            'file' => [['name' => 'pagina.pdf', 'type' => 'application/pdf', 'content' => '<html><script>alert(1)</script></html>']],
        ]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Só são aceites ficheiros PDF, DOCX, XLSX, ODT ou ODS.', $this->body());
    }

/**
 * Fields of the form.
 *
 * @param string $title Title.
 * @param string $category Category.
 * @param string $publishedAt Publication (Lisbon time) or ''.
 * @return array<string, string>
 */
    private function _fields(string $title, string $category, string $publishedAt): array {
        return ['title' => $title, 'category' => $category, 'description' => '', 'published_at' => $publishedAt];
    }

/**
 * A small PDF to send.
 *
 * @param string $name File name.
 * @return array
 */
    private function _pdf(string $name): array {
        return ['file' => [['name' => $name, 'type' => 'application/pdf', 'content' => "%PDF-1.4\n%" . str_repeat('x', 900) . "\n%%EOF\n"]]];
    }

/**
 * Logs in as the staff account.
 *
 * @return void
 */
    private function _login(): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@documentos.example', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

/**
 * A document of the test tenant by title.
 *
 * @param string $title Title.
 * @return \Nata\ORM\Entity
 */
    private function _document(string $title): Entity {
        $document = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Documents.Documents')->find()->where(['Documents.title' => $title])->first());
        $this->assertNotNull($document, $title);

        return $document;
    }

/**
 * A file of the test tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 */
    private function _file(int $id): Entity {
        $file = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Files.Files')->find()->where(['Files.id' => $id])->first());
        $this->assertNotNull($file);

        return $file;
    }

}
