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
 * Create a scheduled news item (Lisbon time stored in UTC), with a unique slug;
 * edit it (the slug stays); delete it after the confirmation.
 *
 * @return void
 */
    public function testCreateEditAndDelete(): void {
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('News.NewsItems')->save(['title' => 'Outra notícia', 'slug' => 'feira-anual']));
        $this->_login('funcionario@exemplo.pt');

        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('name="' . self::FORM . '[title]"', $this->body());
        $this->assertStringContainsString('type="datetime-local"', $this->body());

        // Required title.
        $this->post(self::HOST, '/gestao/noticias/nova', [self::FORM => ['title' => '', 'summary' => '', 'body' => '', 'published_at' => '']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('aria-invalid="true"', $this->body());
        $this->assertSame(1, $this->_count());

        $this->post(self::HOST, '/gestao/noticias/nova', [self::FORM => [
            'title' => 'Feira Anual',
            'summary' => 'Resumo.',
            'body' => "Parágrafo um.\n\nParágrafo dois.",
            'published_at' => '2099-07-15T10:30',
        ]]);
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('/gestao/noticias', (string)$this->location());
        $this->assertSame(2, $this->_count(), 'The existing news item with the same slug was not replaced.');

        $created = $this->_find('Feira Anual');
        $this->assertSame('feira-anual-2', $created->slug);
        $this->assertSame('2099-07-15 09:30:00', $this->_utcString($created->published_at), 'Lisbon summer time (UTC+1) stored in UTC.');

        $this->get(self::HOST, '/gestao/noticias');
        $this->assertStringContainsString('Notícia guardada.', $this->body());
        $this->assertStringContainsString('Agendada', $this->body());
        $this->get(self::HOST, '/gestao/noticias');
        $this->assertStringNotContainsString('Notícia guardada.', $this->body(), 'The message is shown once.');

        $this->get(self::HOST, '/noticias/feira-anual-2');
        $this->assertSame(404, $this->statusCode(), 'Scheduled: not public yet.');

        $this->get(self::HOST, '/gestao/noticias/' . $created->id . '/editar');
        $this->assertStringContainsString('value="2099-07-15T10:30"', $this->body(), 'Shown in Lisbon time.');
        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/editar', [self::FORM => [
            'title' => 'Feira Anual renovada',
            'summary' => 'Resumo.',
            'body' => 'Texto.',
            'published_at' => '2020-01-10T10:00',
        ]]);
        $this->assertSame(303, $this->statusCode());
        $edited = $this->_find('Feira Anual renovada');
        $this->assertSame('feira-anual-2', $edited->slug, 'The public address does not change.');
        $this->get(self::HOST, '/noticias/feira-anual-2');
        $this->assertSame(200, $this->statusCode());

        $this->get(self::HOST, '/gestao/noticias/' . $created->id . '/apagar');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('«Feira Anual renovada»', $this->body());
        $this->assertSame(2, $this->_count(), 'GET only confirms.');

        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/apagar', [], false);
        $this->assertSame(403, $this->statusCode(), 'Without the CSRF token.');
        $this->assertSame(2, $this->_count());

        $this->post(self::HOST, '/gestao/noticias/' . $created->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(1, $this->_count());
    }

/**
 * The optional image: refused when it is not an image; stored, replaced (the
 * old file deleted), removed, and deleted with the news item.
 *
 * @return void
 */
    public function testImage(): void {
        $this->_login('funcionario@exemplo.pt');
        $fields = ['title' => 'Com imagem', 'summary' => '', 'body' => 'Texto.', 'image_alt' => ' Uma praça ', 'published_at' => '2020-01-10T10:00'];

        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertStringContainsString('enctype="multipart/form-data"', $this->body());
        $this->postMultipart(self::HOST, '/gestao/noticias/nova', [self::FORM => $fields], ['image' => [['name' => 'imagem.png', 'type' => 'image/png', 'content' => 'não é uma imagem']]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Veja o problema na imagem.', $this->body());
        $this->assertSame(0, $this->_count());

        $this->postMultipart(self::HOST, '/gestao/noticias/nova', [self::FORM => $fields], $this->_image());
        $this->assertSame(303, $this->statusCode(), $this->body());
        $item = $this->_find('Com imagem');
        $this->assertSame('Uma praça', $item->image_alt);
        $firstImage = FileStorage::publicDir() . (string)$item->image_path;
        $this->assertFileExists($firstImage);
        $this->assertStringEndsWith('.png', $firstImage);

        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/noticias/' . $item->id . '/editar', [self::FORM => $fields], $this->_image());
        $this->assertSame(303, $this->statusCode(), $this->body());
        $secondImage = FileStorage::publicDir() . (string)$this->_find('Com imagem')->image_path;
        $this->assertFileDoesNotExist($firstImage, 'The replaced image is deleted.');
        $this->assertFileExists($secondImage);

        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/noticias/' . $item->id . '/editar', [self::FORM => ['remove_image' => '1'] + $fields]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $removed = $this->_find('Com imagem');
        $this->assertNull($removed->image_path);
        $this->assertNull($removed->image_alt);
        $this->assertFileDoesNotExist($secondImage);

        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/noticias/' . $item->id . '/editar', [self::FORM => $fields], $this->_image());
        $thirdImage = FileStorage::publicDir() . (string)$this->_find('Com imagem')->image_path;
        $this->assertFileExists($thirdImage);
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertFileDoesNotExist($thirdImage, 'Deleted with the news item.');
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
