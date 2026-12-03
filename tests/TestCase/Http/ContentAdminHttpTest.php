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
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Management of the notices, the agenda and the pages through real requests:
 * the checkboxes, the dates in Lisbon time, an end before its start, and what
 * the public site shows after saving.
 */
class ContentAdminHttpTest extends HttpTestCase {

/**
 * Password of the test account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'gestao-conteudo.localhost';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the content features and a logged-in executivo account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('gestao-conteudo');
        $this->setFeatures($this->_tenant, ['news' => true, 'notices' => true, 'events' => true, 'pages' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'executivo@exemplo.pt',
                'name' => 'Membro do executivo',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::EXECUTIVO, Actor::console(new ConsoleCommand()));
        });
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'executivo@exemplo.pt', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

/**
 * An urgent notice goes to the top of the home page; an end before the start is
 * refused; unchecking "urgent" stores 0.
 *
 * @return void
 */
    public function testNotices(): void {
        $this->get(self::HOST, '/gestao');
        foreach (['/gestao/noticias', '/gestao/avisos', '/gestao/agenda', '/gestao/paginas'] as $url) {
            $this->assertStringContainsString('href="' . $url . '"', $this->body());
        }

        $this->post(self::HOST, '/gestao/avisos/novo', ['notice__main' => [
            'title' => 'Corte de estrada',
            'body' => 'Texto.',
            'urgent' => '1',
            'starts_at' => '2026-01-10T10:00',
            'ends_at' => '2026-01-09T10:00',
        ]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('O fim tem de ser depois do início.', $this->body());
        $this->assertSame(0, $this->_count('Notices.Notices'));

        $this->post(self::HOST, '/gestao/avisos/novo', ['notice__main' => [
            'title' => 'Corte de estrada',
            'body' => 'Texto.',
            'urgent' => '1',
            'starts_at' => '',
            'ends_at' => '2099-01-09T10:00',
        ]]);
        $this->assertSame(303, $this->statusCode());
        $notice = $this->_first('Notices.Notices');
        $this->assertSame(1, (int)$notice->urgent);

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('id="home-urgent-notices"', $this->body());
        $this->assertStringContainsString('Corte de estrada', $this->body());

        $this->get(self::HOST, '/gestao/avisos/' . $notice->id . '/editar');
        $this->assertStringContainsString('checked', $this->body());
        $this->post(self::HOST, '/gestao/avisos/' . $notice->id . '/editar', ['notice__main' => [
            'title' => 'Corte de estrada',
            'body' => 'Texto.',
            'urgent' => '0',
            'starts_at' => '',
            'ends_at' => '',
        ]]);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(0, (int)$this->_first('Notices.Notices')->urgent);
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('id="home-urgent-notices"', $this->body());
    }

/**
 * When a notice happens is separate from its publication: the end needs a
 * start and comes after it; saved in Lisbon time.
 *
 * @return void
 */
    public function testNoticeOccurrence(): void {
        $fields = ['title' => 'Corte de água', 'body' => 'Texto.', 'urgent' => '0', 'starts_at' => '', 'ends_at' => ''];

        $this->post(self::HOST, '/gestao/avisos/novo', ['notice__main' => ['occurs_from' => '', 'occurs_until' => '2099-07-04T13:00'] + $fields]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Indique também o início.', $this->body());
        $this->post(self::HOST, '/gestao/avisos/novo', ['notice__main' => ['occurs_from' => '2099-07-04T13:00', 'occurs_until' => '2099-07-04T09:00'] + $fields]);
        $this->assertStringContainsString('O fim tem de ser depois do início.', $this->body());
        $this->assertSame(0, $this->_count('Notices.Notices'));

        $this->post(self::HOST, '/gestao/avisos/novo', ['notice__main' => ['occurs_from' => '2099-07-04T09:00', 'occurs_until' => '2099-07-04T13:00'] + $fields]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $notice = $this->_first('Notices.Notices');
        $this->assertSame('2099-07-04 08:00:00', (string)$notice->occurs_from,'Lisbon summer time stored in UTC.');
        $this->assertNull($notice->ends_at, 'The publication is separate.');

        $this->get(self::HOST, '/gestao/avisos');
        $this->assertStringContainsString('4 de julho de 2099, das 09:00 às 13:00', $this->body());
        $this->get(self::HOST, '/avisos');
        $this->assertStringContainsString('4 de julho de 2099, das 09:00 às 13:00', $this->body());
    }

/**
 * An event needs a start; saved in Lisbon time, it shows in the public agenda
 * with the same time.
 *
 * @return void
 */
    public function testEvents(): void {
        $this->post(self::HOST, '/gestao/agenda/novo', ['event__main' => ['title' => 'Feira', 'kind' => 'event', 'location' => '', 'starts_at' => '', 'ends_at' => '', 'description' => '']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame(0, $this->_count('Events.Events'));

        $this->post(self::HOST, '/gestao/agenda/novo', ['event__main' => [
            'title' => 'Feira de verão',
            'kind' => 'service',
            'location' => 'Largo',
            'starts_at' => '2099-07-15T10:00',
            'ends_at' => '2099-07-15T19:00',
            'description' => 'Bancas e música.',
        ]]);
        $this->assertSame(303, $this->statusCode());

        $this->assertSame('service', (string)$this->_first('Events.Events')->kind);

        $this->get(self::HOST, '/agenda');
        $this->assertStringContainsString('15 de julho de 2099, das 10:00 às 19:00', $this->body());
        $this->assertStringContainsString('<p class="kicker">Serviço da junta</p>', $this->body());
    }

/**
 * A published page gets a slug and is public; unpublished, it gives 404.
 *
 * @return void
 */
    public function testPages(): void {
        $this->post(self::HOST, '/gestao/paginas/nova', ['page__main' => ['title' => 'A Freguesia', 'body' => 'História.', 'published' => '1']]);
        $this->assertSame(303, $this->statusCode());
        $page = $this->_first('Pages.Pages');
        $this->assertSame('a-freguesia', $page->slug);

        $this->get(self::HOST, '/paginas/a-freguesia');
        $this->assertSame(200, $this->statusCode());

        $this->post(self::HOST, '/gestao/paginas/' . $page->id . '/editar', ['page__main' => ['title' => 'A Freguesia', 'body' => 'História.', 'published' => '0']]);
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/paginas/a-freguesia');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Number of rows of a table in the test tenant.
 *
 * @param string $table Table.
 * @return int
 */
    private function _count(string $table): int {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get($table)->find()->count());
    }

/**
 * The first row of a table in the test tenant.
 *
 * @param string $table Table.
 * @return \Nata\ORM\Entity
 */
    private function _first(string $table): Entity {
        $row = $this->withTenant($this->_tenant, fn () => TableRegistry::get($table)->find()->first());
        $this->assertNotNull($row, $table);

        return $row;
    }

}
