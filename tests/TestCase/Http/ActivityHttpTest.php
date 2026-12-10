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
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Activity of the junta through real requests: work registered in the
 * management area (with a photo, described), listed by month, filtered by
 * category and month, shared from its page, on the home page and in the
 * search; a hidden one or one of a day still to come is not public; each
 * freguesia sees only its own.
 */
class ActivityHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'atividade.localhost';

/**
 * Field prefix of the form.
 *
 * @var string
 */
    private const FORM = 'activity_entry__main';

/**
 * Password of the staff account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * The photos field sent without JavaScript (the plain file input).
 *
 * @var array
 */
    private const WITHOUT_JS = [Photos::WITHOUT_JS_INPUT => ['photos' => '1']];

/**
 * A 1x1 PNG.
 *
 * @var string
 */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the activity feature and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('atividade');
        $this->setFeatures($this->_tenant, ['activity' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@atividade.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Register, list, filter, share, hide.
 *
 * @return void
 */
    public function testActivityLife(): void {
        $this->get(self::HOST, '/gestao/atividade');
        $this->assertSame(302, $this->statusCode(), 'The management needs a session.');
        $this->get(self::HOST, '/atividade');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Ainda não há trabalho registado.', $this->body());

        $this->_login();
        $this->get(self::HOST, '/gestao/atividade/novo');
        $this->assertSame(200, $this->statusCode());

        // A photo (without JavaScript), then its description.
        $this->postMultipart(self::HOST, '/gestao/atividade/novo', self::WITHOUT_JS + [self::FORM => $this->_fields('Repavimentação da Rua Nova', 'works', '-1 day')], $this->_image());
        $this->assertSame(303, $this->statusCode(), $this->body());
        $works = $this->_entry('Repavimentação da Rua Nova');
        $photo = $this->_photo($works);
        $this->assertNotNull($photo);
        $this->postMultipart(self::HOST, '/gestao/atividade/' . $works->id . '/editar', self::WITHOUT_JS + [Photos::DESCRIPTION_INPUT => ['photos' => [(string)$photo->id => 'Rua com alcatrão novo']], self::FORM => $this->_fields('Repavimentação da Rua Nova', 'works', '-1 day')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->postMultipart(self::HOST, '/gestao/atividade/novo', [self::FORM => $this->_fields('Limpeza das valetas', 'cleaning', 'first day of last month')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->postMultipart(self::HOST, '/gestao/atividade/novo', [self::FORM => $this->_fields('Festa de amanhã', 'events', '+1 day')]);
        $this->postMultipart(self::HOST, '/gestao/atividade/novo', [self::FORM => $this->_fields('Trabalho por rever', 'works', '-2 days', ['published' => []])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('Rua com alcatrão novo', $this->_photo($works)->description);

        $this->get(self::HOST, '/gestao/atividade');
        $this->assertStringContainsString('Trabalho por rever', $this->body());
        $this->assertStringContainsString('Escondido', $this->body());

        // The public page: by month, never hidden nor still to come.
        $thisMonth = $this->_month('-1 day');
        $lastMonth = $this->_month('first day of last month');
        $this->get(self::HOST, '/atividade');
        $body = $this->body();
        $this->assertStringContainsString('Repavimentação da Rua Nova', $body);
        $this->assertStringContainsString('Limpeza das valetas', $body);
        $this->assertStringNotContainsString('Festa de amanhã', $body);
        $this->assertStringNotContainsString('Trabalho por rever', $body);
        $this->assertStringContainsString('id="activity-' . $lastMonth . '"', $body);
        $this->assertStringContainsString('<option value="' . $lastMonth . '">', $body);

        $this->get(self::HOST, '/atividade?categoria=limpeza');
        $this->assertStringContainsString('Limpeza das valetas', $this->body());
        $this->assertStringNotContainsString('Repavimentação da Rua Nova', $this->body());
        $this->assertStringContainsString('href="/atividade?categoria=limpeza" class="news-category-chip" aria-current="page"', $this->body());
        if ($thisMonth !== $lastMonth) {
            $this->get(self::HOST, '/atividade?mes=' . $lastMonth);
            $this->assertStringContainsString('Limpeza das valetas', $this->body());
            $this->assertStringNotContainsString('Repavimentação da Rua Nova', $this->body());
        }
        $this->get(self::HOST, '/atividade?categoria=eventos');
        $this->assertStringContainsString('Não há trabalho registado com estes filtros.', $this->body());
        $this->get(self::HOST, '/atividade?mes=nada');
        $this->assertSame(200, $this->statusCode(), 'An unknown month is ignored.');
        $this->assertStringContainsString('Repavimentação da Rua Nova', $this->body());

        // Its page: the photo described, the links to share it, Open Graph.
        $this->get(self::HOST, '/atividade/' . $works->id);
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('alt="Rua com alcatrão novo"', $body);
        $this->assertStringContainsString('https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode('https://' . self::HOST . '/atividade/' . $works->id), $body);
        $this->assertStringContainsString('https://wa.me/?text=', $body);
        $this->assertStringContainsString('property="og:title" content="Repavimentação da Rua Nova"', $body);
        $this->assertStringContainsString('property="og:type" content="article"', $body);

        foreach (['Festa de amanhã', 'Trabalho por rever'] as $title) {
            $this->get(self::HOST, '/atividade/' . $this->_entry($title)->id);
            $this->assertSame(404, $this->statusCode(), $title);
        }

        // Home page and search.
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('id="home-activity"', $this->body());
        $this->assertStringContainsString('href="/atividade/' . $works->id . '"', $this->body());
        $this->get(self::HOST, '/pesquisa?q=valetas');
        $this->assertStringContainsString('Limpeza das valetas', $this->body());

        // Deleted with its photos.
        $imagePath = FileStorage::publicDir() . (string)$photo->path;
        $this->assertFileExists($imagePath);
        $this->get(self::HOST, '/gestao/atividade/' . $works->id . '/apagar');
        $this->assertStringContainsString('com as fotografias', $this->body());
        $this->post(self::HOST, '/gestao/atividade/' . $works->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertFileDoesNotExist($imagePath);
    }

/**
 * A freguesia never sees the work of another; without the feature, nothing.
 *
 * @return void
 */
    public function testOtherFreguesia(): void {
        $other = $this->createTenant('outra');
        $this->setFeatures($other, ['activity' => true]);
        $this->_login();
        $this->get(self::HOST, '/gestao/atividade/novo');
        $this->postMultipart(self::HOST, '/gestao/atividade/novo', [self::FORM => $this->_fields('Limpeza das valetas', 'cleaning', '-1 day')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $entry = $this->_entry('Limpeza das valetas');

        $this->get('outra.localhost', '/atividade');
        $this->assertStringNotContainsString('Limpeza das valetas', $this->body());
        $this->get('outra.localhost', '/atividade/' . $entry->id);
        $this->assertSame(404, $this->statusCode());

        $this->setFeatures($other, ['activity' => false]);
        $this->get('outra.localhost', '/atividade');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The fields of the form.
 *
 * @param string $title Title.
 * @param string $category Category.
 * @param string $day Relative day ("-1 day"), Lisbon time.
 * @param array $overrides Other values.
 * @return array<string, mixed>
 */
    private function _fields(string $title, string $category, string $day, array $overrides = []): array {
        return $overrides + [
            'title' => $title,
            'category' => $category,
            'done_on' => (new DateTimeImmutable($day, new DateTimeZone('Europe/Lisbon')))->format('Y-m-d'),
            'place' => 'Rua Nova',
            'body' => "O que foi feito.\n\nE para quê.",
            'published' => ['1'],
            'image_focus' => '50-50',
        ];
    }

/**
 * Month of a relative day, AAAA-MM (Lisbon time).
 *
 * @param string $day Relative day.
 * @return string
 */
    private function _month(string $day): string {
        return (new DateTimeImmutable($day, new DateTimeZone('Europe/Lisbon')))->format('Y-m');
    }

/**
 * A photo to send.
 *
 * @return array
 */
    private function _image(): array {
        return ['photos' => [['name' => 'rua.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]]];
    }

/**
 * The cover of a piece of work.
 *
 * @param \Nata\ORM\Entity $entry Piece of work.
 * @return \Nata\ORM\Entity|null
 */
    private function _photo(Entity $entry): ?Entity {
        return $this->withTenant($this->_tenant, fn () => Photos::cover($entry));
    }

/**
 * A piece of work of the test tenant by title.
 *
 * @param string $title Title.
 * @return \Nata\ORM\Entity
 */
    private function _entry(string $title): Entity {
        $entry = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Activity.ActivityEntries')->find()->where(['ActivityEntries.title' => $title])->first());
        $this->assertNotNull($entry, $title);

        return $entry;
    }

/**
 * Logs in as the staff account.
 *
 * @return void
 */
    private function _login(): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@atividade.example', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

}
