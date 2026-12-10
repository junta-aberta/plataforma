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
use App\Core\Files\Photos;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeInterface;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Management of the news (/gestao/noticias) through real requests: access by
 * role and feature, the management layout and menu, create (slug, scheduled
 * publication in Lisbon time), edit, delete with confirmation and CSRF, and the
 * rows of another tenant.
 */
class NewsAdminHttpTest extends HttpTestCase {

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'gestao-noticias.localhost';

/**
 * Field names of the news form.
 *
 * @var string
 */
    private const FORM = 'news_item__main';

/**
 * Field names of the form of the actions (trash, restore).
 *
 * @var string
 */
    private const ACTION = 'news_item__action';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the news feature and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('gestao-noticias', ['name' => 'Freguesia de Gestão Teste']);
        $this->setFeatures($this->_tenant, ['news' => true, 'events' => false]);
        $this->_account('funcionario@exemplo.pt', Roles::STAFF);
        $this->_account('fregues@exemplo.pt', Roles::FREGUES);
    }

/**
 * Without a session: login; a fregues: 403; staff: the list, in the management
 * layout, with the menu of the enabled modules.
 *
 * @return void
 */
    public function testAccess(): void {
        $this->get(self::HOST, '/gestao/noticias');
        $this->assertSame(302, $this->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->location());

        $this->_login('fregues@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias');
        $this->assertSame(403, $this->statusCode());

        $this->_login('funcionario@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('<nav aria-label="Menu da gestão"', $this->body());
        $this->assertStringContainsString('href="/gestao/noticias" class="admin-nav-sublink" aria-current="page"', $this->body());
        $this->assertMatchesRegularExpression('#<details class="admin-nav-group is-current" open>\s*<summary class="admin-nav-link">.*?Conteúdos#s', $this->body(), 'The group of the current section starts open.');
        $this->assertStringNotContainsString('href="/gestao/agenda"', $this->body(), 'Disabled modules are not in the menu.');
        $this->assertStringContainsString('Ainda não há notícias.', $this->body());

        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('<a href="/gestao/noticias/nova" class="button">', $this->body(), 'The shortcut of the module on the management home.');
    }

/**
 * With the feature disabled, the management pages give 404.
 *
 * @return void
 */
    public function testDisabledFeature(): void {
        $this->setFeatures($this->_tenant, ['news' => false]);
        $this->_login('funcionario@exemplo.pt');

        $this->get(self::HOST, '/gestao/noticias');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The workflow of an executivo: a draft (the editor stays open, the text is
 * cleaned, the author is recorded), scheduled for a day and an hour in Lisbon
 * time, published now (the date and the address stay), private (only by its
 * link), to the trash and back, and deleted for good only from the trash.
 *
 * @return void
 */
    public function testDraftSchedulePublishAndTrash(): void {
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('News.NewsItems')->save(['title' => 'Outra notícia', 'slug' => 'feira-anual']));
        $executivo = $this->_account('executivo@exemplo.pt', Roles::EXECUTIVO);
        $this->_login('executivo@exemplo.pt');

        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertSame(200, $this->statusCode());
        foreach (['name="' . self::FORM . '[title]"', 'form-text-editor', 'name="' . self::FORM . '[when]"', 'type="time"', 'formaction="?acao=rascunho"', 'formaction="/gestao/noticias/pre-visualizar" formtarget="_blank"', 'formaction="?acao=publicar"', '0 de 200 caracteres'] as $expected) {
            $this->assertStringContainsString($expected, $this->body());
        }
        $this->assertStringNotContainsString('Mover para o lixo', $this->body(), 'A new news item cannot go to the trash.');

        // Required title.
        $this->post(self::HOST, '/gestao/noticias/nova?acao=rascunho', [self::FORM => ['title' => '', 'body' => '']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('aria-invalid="true"', $this->body());
        $this->assertSame(1, $this->_count());

        $this->post(self::HOST, '/gestao/noticias/nova?acao=rascunho', [self::FORM => [
            'title' => 'Feira Anual',
            'summary' => 'Resumo.',
            'body' => '<p>Parágrafo <strong>um</strong>.</p><p><br></p><script>alert(1)</script><p>Parágrafo dois.</p>',
            'when' => 'now',
        ]]);
        $this->assertSame(303, $this->statusCode());
        $created = $this->_find('Feira Anual');
        $this->assertStringEndsWith('/gestao/noticias/' . $created->id . '/editar', (string)$this->location(), 'The editor stays open.');
        $this->assertSame(2, $this->_count(), 'The existing news item with the same slug was not replaced.');
        $this->assertSame('feira-anual-2', $created->slug);
        $this->assertSame('draft', $created->status);
        $this->assertNull($created->published_at);
        $this->assertSame('<p>Parágrafo <strong>um</strong>.</p><p>Parágrafo dois.</p>', $created->body);
        $this->assertSame((int)$executivo->id, (int)$created->author_id);

        $this->get(self::HOST, '/gestao/noticias/' . $created->id . '/editar');
        $this->assertStringContainsString('Rascunho guardado.', $this->body());
        $this->assertStringContainsString('Rascunho guardado às ', $this->body());
        $this->assertStringContainsString('data-autosave-url="/gestao/noticias/' . $created->id . '/guardar-rascunho"', $this->body());
        $this->assertStringContainsString('Criada por Conta executivo@exemplo.pt', $this->body());
        $this->assertStringContainsString('Mover para o lixo', $this->body());

        // Scheduled (Lisbon summer time, UTC+1).
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/editar?acao=publicar', [self::FORM => [
            'title' => 'Feira Anual', 'body' => '<p>Texto.</p>', 'when' => 'schedule', 'publish_date' => '', 'publish_time' => '',
        ]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Indique o dia e a hora da publicação.', $this->body());
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/editar?acao=publicar', [self::FORM => [
            'title' => 'Feira Anual', 'body' => '<p>Texto.</p>', 'when' => 'schedule', 'publish_date' => '2099-07-15', 'publish_time' => '10:30', 'visibility' => 'public',
        ]]);
        $this->assertSame(303, $this->statusCode());
        $scheduled = $this->_find('Feira Anual');
        $this->assertSame('published', $scheduled->status);
        $this->assertSame('2099-07-15 09:30:00', $this->_utcString($scheduled->published_at));
        $this->get(self::HOST, '/gestao/noticias/' . $created->id . '/editar');
        $this->assertStringContainsString('Notícia agendada para 15 de julho de 2099, às 10:30.', $this->body());
        $this->assertStringContainsString('value="2099-07-15"', $this->body());
        $this->assertStringContainsString('value="10:30"', $this->body());
        $this->assertMatchesRegularExpression('#data-publish-button[^>]*>Agendar</button>#', $this->body());
        $this->get(self::HOST, '/noticias/feira-anual-2');
        $this->assertSame(404, $this->statusCode(), 'Scheduled: not public yet.');
        $this->get(self::HOST, '/gestao/noticias?estado=agendadas');
        $this->assertStringContainsString('Feira Anual', $this->body());
        $this->assertStringContainsString('admin-tab-count">(1)', $this->body());

        // Published now.
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/editar?acao=publicar', [self::FORM => [
            'title' => 'Feira Anual renovada', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'public',
        ]]);
        $this->assertSame(303, $this->statusCode());
        $published = $this->_find('Feira Anual renovada');
        $this->assertSame('feira-anual-2', $published->slug, 'The public address does not change.');
        $this->assertLessThan(60, abs(strtotime($this->_utcString($published->published_at) . ' UTC') - time()));
        $this->get(self::HOST, '/noticias/feira-anual-2');
        $this->assertSame(200, $this->statusCode());
        $this->get(self::HOST, '/gestao/noticias/' . $created->id . '/editar');
        $this->assertStringContainsString('Notícia publicada.', $this->body());
        $this->assertStringContainsString('Manter a data de publicação', $this->body());
        $this->assertStringContainsString('Mudar para rascunho', $this->body());

        // Private: out of the list, open by its link.
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/editar?acao=publicar', [self::FORM => [
            'title' => 'Feira Anual renovada', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'private',
        ]]);
        $this->assertSame('private', $this->_find('Feira Anual renovada')->status);
        $this->assertSame($this->_utcString($published->published_at), $this->_utcString($this->_find('Feira Anual renovada')->published_at), 'The date stays.');
        $this->get(self::HOST, '/noticias');
        $this->assertStringNotContainsString('Feira Anual renovada', $this->body());
        $this->get(self::HOST, '/noticias/feira-anual-2');
        $this->assertSame(200, $this->statusCode());

        // Trash and back.
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/apagar');
        $this->assertSame(404, $this->statusCode(), 'Deleted for good only from the trash.');
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/lixo', [self::ACTION => ['confirm' => 1]]);
        $this->assertSame(303, $this->statusCode());
        $this->assertNotNull($this->_find('Feira Anual renovada')->trashed_at);
        $this->get(self::HOST, '/noticias/feira-anual-2');
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/gestao/noticias');
        $this->assertStringContainsString('«Feira Anual renovada» foi para o lixo.', $this->body());
        $this->assertStringContainsString('href="/gestao/noticias?estado=lixo"', $this->body());
        $this->get(self::HOST, '/gestao/noticias/' . $created->id . '/editar');
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/gestao/noticias?estado=lixo');
        $this->assertStringContainsString('formaction="/gestao/noticias/' . $created->id . '/repor"', $this->body());
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/repor', [self::ACTION => ['confirm' => 1]]);
        $this->assertSame(303, $this->statusCode());
        $restored = $this->_find('Feira Anual renovada');
        $this->assertNull($restored->trashed_at);
        $this->assertSame('private', $restored->status, 'Restored in the state it had.');

        // Deleted for good, from the trash.
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/lixo', [self::ACTION => ['confirm' => 1]]);
        $this->get(self::HOST, '/gestao/noticias/' . $created->id . '/apagar');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('«Feira Anual renovada»', $this->body());
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/apagar', [], false);
        $this->assertSame(403, $this->statusCode(), 'Without the CSRF token.');
        $this->assertSame(2, $this->_count());
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(1, $this->_count());
    }

/**
 * Staff sends for review (never publishes); the dashboard shows the news
 * waiting; the executivo publishes; then staff cannot change it nor move it
 * to the trash.
 *
 * @return void
 */
    public function testReviewByStaff(): void {
        $this->_account('executivo@exemplo.pt', Roles::EXECUTIVO);
        $this->_login('funcionario@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertStringContainsString('formaction="?acao=rever"', $this->body());
        $this->assertStringNotContainsString('formaction="?acao=publicar"', $this->body());
        $this->assertStringNotContainsString('name="' . self::FORM . '[visibility]"', $this->body());

        $this->post(self::HOST, '/gestao/noticias/nova?acao=publicar', [self::FORM => ['title' => 'Horário de verão', 'body' => '<p>Texto.</p>', 'when' => 'now']]);
        $this->assertSame(303, $this->statusCode());
        $item = $this->_find('Horário de verão');
        $this->assertSame('pending', $item->status, 'Staff cannot publish: it goes for review.');
        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->assertStringContainsString('Notícia enviada para revisão.', $this->body());
        $this->assertStringContainsString('Pendente de revisão', $this->body());

        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('1 notícia à espera de revisão', $this->body());

        $this->_login('executivo@exemplo.pt');
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/editar?acao=publicar', [self::FORM => ['title' => 'Horário de verão', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'public']]);
        $this->assertSame('published', $this->_find('Horário de verão')->status);

        $this->_login('funcionario@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->assertStringContainsString('Esta notícia está publicada: só o executivo ou o administrador da junta a pode alterar.', $this->body());
        $this->assertStringNotContainsString('Mover para o lixo', $this->body());
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/editar?acao=rascunho', [self::FORM => ['title' => 'Mudado', 'body' => '<p>Texto.</p>', 'when' => 'now']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame('published', $this->_find('Horário de verão')->status);
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/lixo', [self::ACTION => ['confirm' => 1]]);
        $this->assertNull($this->_find('Horário de verão')->trashed_at);
    }

/**
 * Pré-visualizar: a POST shows what is in the form, as the site shows it,
 * without saving; a GET shows what is saved.
 *
 * @return void
 */
    public function testPreview(): void {
        $this->_login('funcionario@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->post(self::HOST, '/gestao/noticias/pre-visualizar', [self::FORM => ['title' => 'Ainda por guardar', 'summary' => 'Um resumo.', 'body' => '<h2>Secção</h2><p>Texto <em>formatado</em>.</p>', 'when' => 'now']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Pré-visualização: rascunho.', $this->body());
        $this->assertStringContainsString('Ainda por guardar', $this->body());
        $this->assertStringContainsString('<h2>Secção</h2><p>Texto <em>formatado</em>.</p>', $this->body());
        $this->assertStringContainsString('<body id="topo" class="site', $this->body(), 'The layout of the site.');
        $this->assertSame(0, $this->_count(), 'Nothing is saved.');

        $this->post(self::HOST, '/gestao/noticias/nova?acao=rascunho', [self::FORM => ['title' => 'Guardada', 'body' => '<p>Texto guardado.</p>', 'when' => 'now']]);
        $item = $this->_find('Guardada');
        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/pre-visualizar');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('<p>Texto guardado.</p>', $this->body());
        $this->assertStringContainsString('href="/gestao/noticias/' . $item->id . '/editar"', $this->body());
    }

/**
 * The automatic save of a draft: the text only, as JSON; never a published
 * news item.
 *
 * @return void
 */
    public function testAutosave(): void {
        $this->_account('executivo@exemplo.pt', Roles::EXECUTIVO);
        $this->_login('executivo@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->post(self::HOST, '/gestao/noticias/nova?acao=rascunho', [self::FORM => ['title' => 'Rascunho automático', 'body' => '<p>Um.</p>', 'when' => 'now']]);
        $item = $this->_find('Rascunho automático');

        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/guardar-rascunho', [self::FORM => ['title' => 'Rascunho automático', 'body' => '<p>Um e dois.</p>', 'summary' => 'Resumo novo.', 'when' => 'schedule']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertMatchesRegularExpression('/^\{"saved":"\d{2}:\d{2}"\}$/', trim($this->body()));
        $saved = $this->_find('Rascunho automático');
        $this->assertSame('<p>Um e dois.</p>', $saved->body);
        $this->assertSame('Resumo novo.', $saved->summary);
        $this->assertSame('draft', $saved->status);

        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/editar?acao=publicar', [self::FORM => ['title' => 'Rascunho automático', 'body' => '<p>Um e dois.</p>', 'when' => 'now', 'visibility' => 'public']]);
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/guardar-rascunho', [self::FORM => ['title' => 'Mudado', 'body' => '<p>Outro.</p>']]);
        $this->assertStringContainsString('"error"', $this->body());
        $this->assertSame('<p>Um e dois.</p>', $this->_find('Rascunho automático')->body);
    }

/**
 * The editor's toolbar and an image uploaded inside the text: the field's
 * token gives a signed URL, the browser PUTs the file to the tenant's folder
 * and saving the news item moves it out of uploads/tmp/ and keeps it in the
 * text. The signed URL does not write in another tenant.
 *
 * @return void
 */
    public function testImageInsideTheText(): void {
        $this->_account('executivo@exemplo.pt', Roles::EXECUTIVO);
        $this->_login('executivo@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertStringContainsString('data-editor-toolbar="', $this->body());
        $this->assertMatchesRegularExpression('/data-upload-token="([^"]+)"/', $this->body());
        preg_match('/data-upload-token="([^"]+)"/', $this->body(), $tokenMatch);
        preg_match('/data-upload-store="([^"]+)"/', $this->body(), $storeMatch);
        $this->assertSame('text_images_' . $this->_tenant->id, $storeMatch[1]);

        $image = imagecreatetruecolor(4, 4);
        ob_start();
        imagepng($image);
        $png = (string)ob_get_clean();
        $sha256 = hash('sha256', $png);
        $this->_request('POST', self::HOST, '/upload/presigned-form-upload-url', (string)json_encode([
            'name' => 'praca.png',
            'field' => self::FORM . '[body]',
            'type' => 'image/png',
            'mime' => 'image/png',
            'size' => strlen($png),
            'extension' => '.png',
            'store' => $storeMatch[1],
            'sha256' => $sha256,
            'token' => html_entity_decode($tokenMatch[1], ENT_QUOTES | ENT_HTML5),
        ]), ['Content-Type' => 'application/json', 'X-CSRF-Token' => $this->csrfToken()]);
        $presigned = json_decode($this->body(), true);
        $this->assertSame(200, $this->statusCode(), $this->body());
        $this->assertStringStartsWith('uploads/tmp/', (string)$presigned['path']);
        $uploadPath = (string)parse_url((string)$presigned['url'], PHP_URL_PATH) . '?' . (string)parse_url((string)$presigned['url'], PHP_URL_QUERY);

        $this->_request('PUT', self::HOST, $uploadPath, $png, ['Content-Type' => 'image/png']);
        $this->assertSame(200, $this->statusCode(), $this->body());
        $tenantFolder = FileStorage::publicDir() . 'tenants' . DS . $this->_tenant->id . DS;
        $this->assertFileExists($tenantFolder . str_replace('/', DS, (string)$presigned['path']));

        $body = '<p>Com imagem.</p><p><img src="blob:x" data-nata-path="' . $presigned['path'] . '" data-nata-store="' . $presigned['store'] . '" alt="Praça"></p>';
        $this->post(self::HOST, '/gestao/noticias/nova?acao=rascunho', [self::FORM => ['title' => 'Com imagem no texto', 'body' => $body, 'when' => 'now']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $finalPath = 'uploads/' . substr((string)$presigned['path'], strlen('uploads/tmp/'));
        $this->assertSame(
            '<p>Com imagem.</p><p><img src="/tenants/' . $this->_tenant->id . '/' . $finalPath . '" alt="Praça"></p>',
            $this->_find('Com imagem no texto')->body
        );
        $this->assertFileExists($tenantFolder . str_replace('/', DS, $finalPath));
        $this->assertFileDoesNotExist($tenantFolder . str_replace('/', DS, (string)$presigned['path']));
        unlink($tenantFolder . str_replace('/', DS, $finalPath));

        // Last: the request to another host ends the session (TenantSession).
        $other = $this->createTenant('outra-noticias');
        $this->setFeatures($other, ['news' => true]);
        $this->_request('PUT', 'outra-noticias.localhost', $uploadPath, $png, ['Content-Type' => 'image/png']);
        $this->assertSame(403, $this->statusCode(), 'Signed for the store of another tenant.');
    }

/**
 * The categories (managed in /gestao/noticias/categorias) and "Destacar na
 * página inicial": the news item large at the top of the highlights, one at a
 * time; deleting a category leaves its news without one.
 *
 * @return void
 */
    public function testCategoriesAndFeatured(): void {
        $this->setFeatures($this->_tenant, ['news' => true, 'highlights' => true]);
        $this->_account('executivo@exemplo.pt', Roles::EXECUTIVO);
        $this->_login('executivo@exemplo.pt');

        $this->get(self::HOST, '/gestao/noticias/categorias/nova');
        $this->post(self::HOST, '/gestao/noticias/categorias/nova', ['news_category__main' => ['name' => 'Festas e tradições']]);
        $this->assertSame(303, $this->statusCode());
        $this->post(self::HOST, '/gestao/noticias/categorias/nova', ['news_category__main' => ['name' => 'Festas e tradições']]);
        $this->assertStringContainsString('Já existe uma categoria com este nome.', $this->body());
        $category = $this->withTenant($this->_tenant, fn () => TableRegistry::get('News.NewsCategories')->find()->first());
        $this->assertSame('festas-e-tradicoes', $category->slug);

        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertStringContainsString('Destacar na página inicial', $this->body());
        $this->assertStringContainsString('<option value="' . $category->id . '">Festas e tradições</option>', $this->body());
        foreach (['Primeira em destaque', 'Segunda em destaque'] as $title) {
            $this->post(self::HOST, '/gestao/noticias/nova?acao=publicar', [self::FORM => ['title' => $title, 'summary' => 'Uma frase.', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'public', 'featured' => '1', 'category_id' => (string)$category->id]]);
            $this->assertSame(303, $this->statusCode(), $title);
        }
        $this->assertSame(0, (int)$this->_find('Primeira em destaque')->featured, 'One at a time.');
        $this->assertSame(1, (int)$this->_find('Segunda em destaque')->featured);
        $this->assertSame((int)$category->id, (int)$this->_find('Segunda em destaque')->category_id);

        $this->get(self::HOST, '/');
        $this->assertMatchesRegularExpression('#<article class="highlight-large-text-only">\s*<p class="kicker">Festas e tradições</p>\s*<h3 class="highlight-large-title"><a href="/noticias/segunda-em-destaque">Segunda em destaque</a></h3>#', $this->body());

        $this->get(self::HOST, '/gestao/noticias?categoria=' . $category->id);
        $this->assertStringContainsString('Segunda em destaque', $this->body());

        $this->get(self::HOST, '/gestao/noticias/categorias/' . $category->id . '/apagar');
        $this->assertStringContainsString('As 2 notícias que a têm ficam sem categoria.', $this->body());
        $this->post(self::HOST, '/gestao/noticias/categorias/' . $category->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertNull($this->_find('Segunda em destaque')->category_id);
    }

/**
 * The photos (App\Core\Files\Photos): without JavaScript, a file that is not
 * an image is refused and several photos are added (the first is the cover);
 * the page shows the cover large and the others as a gallery for the
 * lightbox. With the uploader, a new photo comes in, the cover changes and
 * each photo gets its description and its place; a photo left out of the
 * field is deleted, and so is one with "Retirar" checked without JavaScript.
 * The photos stay in the trash and go with the news item.
 *
 * @return void
 */
    public function testPhotos(): void {
        $this->_account('executivo@exemplo.pt', Roles::EXECUTIVO);
        $this->_login('executivo@exemplo.pt');
        $fields = ['title' => 'Com fotografias', 'summary' => '', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'public'];
        $withoutJavaScript = ['_photos_without_js' => ['photos' => '1']];

        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertStringContainsString('enctype="multipart/form-data"', $this->body());
        $this->assertStringContainsString('name="_photos_without_js[photos]" value="1"', $this->body(), 'The <noscript> says the form went without JavaScript.');
        $this->postMultipart(self::HOST, '/gestao/noticias/nova?acao=publicar', $withoutJavaScript + [self::FORM => $fields], ['photos' => [['name' => 'imagem.png', 'type' => 'image/png', 'content' => 'não é uma imagem']]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Só são aceites ficheiros JPG, PNG ou WebP.', $this->body());
        $this->assertSame(0, $this->_count());

        $this->postMultipart(self::HOST, '/gestao/noticias/nova?acao=publicar', $withoutJavaScript + [self::FORM => $fields], ['photos' => [$this->_image()['image'][0], $this->_image()['image'][0]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $item = $this->_find('Com fotografias');
        [$first, $second] = $this->_photos($item);
        $this->assertSame([1, 0], [(int)$first->featured, (int)$second->featured], 'The first photo is the cover.');
        $this->assertSame([0, 1], [(int)$first->position, (int)$second->position]);
        $this->assertSame(['News.NewsItems', 'Photos', 'public'], [$first->attached_to_model, $first->attached_to_association, $first->store]);
        $firstFile = FileStorage::publicDir() . (string)$first->path;
        $secondFile = FileStorage::publicDir() . (string)$second->path;
        $this->assertFileExists($firstFile);
        $this->assertStringEndsWith('.png', $firstFile);

        $this->get(self::HOST, '/noticias/com-fotografias');
        $this->assertStringContainsString('class="news-hero-image"', $this->body());
        $this->assertStringContainsString('alt="Fotografia 1 de Com fotografias"', $this->body(), 'Without a description, the alt says which photo it is.');
        $this->assertStringContainsString('data-gallery', $this->body());
        $this->assertStringContainsString('<a href="/' . $second->path . '" class="photo-gallery-link" data-gallery-item', $this->body(), 'The other photo opens in the lightbox (or in the browser).');

        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->assertStringContainsString('<img src="/' . $first->path . '" alt="" class="focus-grid-image" data-focus-image>', $this->body(), 'The cover under the dots of the point of interest.');
        $this->assertStringContainsString('name="_photos_remove[photos][]" value="' . $second->id . '"', $this->body(), 'Without JavaScript, each photo has "Retirar".');

        // With the uploader: a third photo, the cover on the second, descriptions and order.
        $new = $this->uploadToField(self::HOST, self::FORM . '-photos', $this->_image()['image'][0]);
        $kept = fn (Entity $photo, array $changes) => $changes + ['id' => $photo->id, 'path' => $photo->path, 'store' => $photo->store, 'name' => $photo->name, 'mime' => $photo->mime, 'size' => $photo->size];
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/editar', [self::FORM => $fields + ['image_focus' => '100-0', 'photos' => [
            $kept($second, ['featured' => 1, 'position' => 0, 'description' => ' O largo novo ']),
            $new + ['featured' => 0, 'position' => 1, 'description' => 'A fonte'],
            $kept($first, ['featured' => 0, 'position' => 2, 'description' => '']),
        ]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $photos = $this->_photos($item);
        $this->assertCount(3, $photos);
        $this->assertSame([(int)$second->id, (int)$first->id], [(int)$photos[0]->id, (int)$photos[2]->id]);
        $this->assertSame([1, 0, 0], array_map(fn ($photo) => (int)$photo->featured, $photos));
        $this->assertSame(['O largo novo', 'A fonte', null], array_map(fn ($photo) => $photo->description, $photos));
        $this->assertSame(['focus_x' => 100, 'focus_y' => 0], array_intersect_key((array)(is_string($photos[0]->metadata) ? json_decode($photos[0]->metadata, true) : $photos[0]->metadata), ['focus_x' => 1, 'focus_y' => 1]), 'The point of interest of the cover.');
        $this->assertFileDoesNotExist(FileStorage::privateDir() . $this->_tenant->id . DS . str_replace('/', DS, $new['path']), 'The temporary copy is gone.');

        // A photo left out of the field is deleted.
        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/editar', [self::FORM => $fields + ['photos' => [
            $kept($photos[0], ['featured' => 1, 'position' => 0, 'description' => 'O largo novo']),
            $kept($photos[1], ['featured' => 0, 'position' => 1, 'description' => 'A fonte']),
        ]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertCount(2, $this->_photos($item));
        $this->assertFileDoesNotExist($firstFile);

        // Without JavaScript: "Retirar".
        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/noticias/' . $item->id . '/editar', $withoutJavaScript + ['_photos_remove' => ['photos' => [(string)$photos[1]->id]], self::FORM => $fields]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $left = $this->_photos($item);
        $this->assertSame([(int)$second->id], array_map(fn ($photo) => (int)$photo->id, $left));
        $this->assertSame(1, (int)$left[0]->featured);

        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/lixo', [self::ACTION => ['confirm' => 1]]);
        $this->assertFileExists($secondFile, 'Kept in the trash.');
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertFileDoesNotExist($secondFile, 'Deleted with the news item.');
        $this->assertSame([], $this->_photos($item));
    }

/**
 * Shared on the networks: the public page of a published news item has its
 * Open Graph tags (article, its image and date), and the editor the link
 * that opens the share dialog of Facebook; a draft has no link.
 *
 * @return void
 */
    public function testOpenGraphAndShare(): void {
        $this->_account('executivo@exemplo.pt', Roles::EXECUTIVO);
        $this->_login('executivo@exemplo.pt');
        $fields = ['title' => 'Obras no largo', 'summary' => 'O largo fecha ao trânsito na próxima semana.', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'public'];

        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->postMultipart(self::HOST, '/gestao/noticias/nova?acao=rascunho', ['_photos_without_js' => ['photos' => '1'], self::FORM => $fields], ['photos' => $this->_image()['image']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $item = $this->_find('Obras no largo');
        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->assertStringNotContainsString('Partilhar no Facebook', $this->body(), 'A draft is not shared.');

        $cover = $this->_photos($item)[0];
        $this->postMultipart(self::HOST, '/gestao/noticias/' . $item->id . '/editar?acao=publicar', ['_photos_without_js' => ['photos' => '1'], self::FORM => $fields]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Files.Files')->save($cover->set('description', 'O largo')));
        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->assertStringContainsString('<a href="https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2F' . self::HOST . '%2Fnoticias%2Fobras-no-largo" target="_blank" rel="noopener">Partilhar no Facebook', $this->body());

        $this->get(self::HOST, '/noticias/obras-no-largo');
        $body = $this->body();
        foreach ([
            '<meta property="og:site_name" content="Freguesia de Gestão Teste">',
            '<meta property="og:type" content="article">',
            '<meta property="og:title" content="Obras no largo">',
            '<meta property="og:url" content="https://' . self::HOST . '/noticias/obras-no-largo">',
            '<meta property="og:description" content="O largo fecha ao trânsito na próxima semana.">',
            '<meta property="og:image" content="https://' . self::HOST . '/' . $cover->path . '">',
            '<meta property="og:image:alt" content="O largo">',
            '<meta property="article:published_time" content="',
            '<meta name="twitter:card" content="',
        ] as $expected) {
            $this->assertStringContainsString($expected, $body);
        }

        // Any other page: the freguesia's defaults.
        $this->get(self::HOST, '/noticias');
        $this->assertStringContainsString('<meta property="og:type" content="website">', $this->body());
        $this->assertStringContainsString('<meta property="og:title" content="Notícias">', $this->body());
    }

/**
 * The RSS feed: valid XML with only the published news (not the drafts, the
 * private ones nor the scheduled ones), the summary or the start of the text,
 * newest first; linked from the head of the pages and from the news page.
 *
 * @return void
 */
    public function testFeed(): void {
        $this->withTenant($this->_tenant, function () {
            $table = TableRegistry::get('News.NewsItems');
            $table->save(['title' => 'Primeira & última', 'slug' => 'primeira', 'status' => 'published', 'published_at' => '2026-12-01 10:00:00', 'summary' => 'Resumo <com> sinais.', 'body' => '<p>Texto.</p>']);
            $table->save(['title' => 'Segunda', 'slug' => 'segunda', 'status' => 'published', 'published_at' => '2026-12-05 10:00:00', 'summary' => '', 'body' => '<p>Só o <strong>texto</strong>.</p>']);
            $table->save(['title' => 'Rascunho', 'slug' => 'rascunho', 'status' => 'draft', 'body' => '']);
            $table->save(['title' => 'Privada', 'slug' => 'privada', 'status' => 'private', 'published_at' => '2026-12-02 10:00:00', 'body' => '']);
            $table->save(['title' => 'Agendada', 'slug' => 'agendada', 'status' => 'published', 'published_at' => '2099-01-01 10:00:00', 'body' => '']);
        });

        $this->get(self::HOST, '/noticias.rss');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringStartsWith('application/rss+xml', (string)$this->header('Content-Type'));
        $xml = simplexml_load_string($this->body());
        $this->assertNotFalse($xml, 'Valid XML.');
        $this->assertSame('Notícias da Freguesia de Gestão Teste', (string)$xml->channel->title);
        $this->assertSame(['Segunda', 'Primeira & última'], array_map('strval', iterator_to_array($xml->channel->xpath('item/title'), false)));
        $this->assertSame('https://' . self::HOST . '/noticias/segunda', (string)$xml->channel->item[0]->link);
        $this->assertSame('Só o texto.', (string)$xml->channel->item[0]->description);
        $this->assertSame('Resumo <com> sinais.', (string)$xml->channel->item[1]->description);
        $this->assertSame('Sat, 05 Dec 2026 10:00:00 +0000', (string)$xml->channel->item[0]->pubDate);

        $this->get(self::HOST, '/noticias');
        $this->assertStringContainsString('<link rel="alternate" type="application/rss+xml" title="Notícias da Freguesia de Gestão Teste" href="/noticias.rss">', $this->body());
        $this->assertStringContainsString('<a href="/noticias.rss">Feed RSS das notícias</a>', $this->body());

        $this->setFeatures($this->_tenant, ['news' => false]);
        $this->get(self::HOST, '/noticias.rss');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * A news item of another tenant can be neither edited nor deleted.
 *
 * @return void
 */
    public function testRowOfAnotherTenant(): void {
        $other = $this->createTenant('outra-gestao');
        $this->setFeatures($other, ['news' => true]);
        $otherItem = $this->withTenant($other, fn () => TableRegistry::get('News.NewsItems')->save(['title' => 'De outra', 'slug' => 'de-outra']));
        $this->_login('funcionario@exemplo.pt');

        $this->get(self::HOST, '/gestao/noticias/' . $otherItem->id . '/editar');
        $this->assertSame(404, $this->statusCode());
        $this->post(self::HOST, '/gestao/noticias/' . $otherItem->id . '/apagar');
        $this->assertSame(404, $this->statusCode());
        $this->assertTrue($this->withTenant($other, fn () => TableRegistry::get('News.NewsItems')->exists(['NewsItems.id' => $otherItem->id])));
    }

/**
 * Number of news items of the test tenant.
 *
 * @return int
 */
    private function _count(): int {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('News.NewsItems')->find()->count());
    }

/**
 * A PNG image to send (1x1).
 *
 * @return array<string, array<int, array{name: string, type: string, content: string}>>
 */
    private function _image(): array {
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

        return ['image' => [['name' => 'imagem.png', 'type' => 'image/png', 'content' => base64_decode($png)]]];
    }

/**
 * The photos of a news item, in order.
 *
 * @param \Nata\ORM\Entity $item News item.
 * @return array<int, \Nata\ORM\Entity>
 */
    private function _photos(Entity $item): array {
        return $this->withTenant($this->_tenant, fn () => Photos::of($item));
    }

/**
 * A news item of the test tenant by title.
 *
 * @param string $title Title.
 * @return \Nata\ORM\Entity
 */
    private function _find(string $title): Entity {
        $item = $this->withTenant($this->_tenant, fn () => TableRegistry::get('News.NewsItems')->find()->andWhere(['NewsItems.title' => $title])->first());
        $this->assertNotNull($item, $title);

        return $item;
    }

/**
 * A stored datetime as "Y-m-d H:i:s".
 *
 * @param mixed $value Value of the entity.
 * @return string
 */
    private function _utcString(mixed $value): string {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : (string)$value;
    }

/**
 * Logs in with an account of the test tenant.
 *
 * @param string $email Email.
 * @return void
 */
    private function _login(string $email): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), 'Login of ' . $email);
    }

/**
 * Creates an account with a role.
 *
 * @param string $email Email.
 * @param string $role Role.
 * @return \Nata\ORM\Entity
 */
    private function _account(string $email, string $role): Entity {
        return $this->withTenant($this->_tenant, function () use ($email, $role) {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Conta ' . $email,
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, $role, Actor::console(new ConsoleCommand()));

            return $account;
        });
    }

}
