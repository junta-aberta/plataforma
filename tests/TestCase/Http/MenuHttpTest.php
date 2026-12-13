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
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The main menu through real requests: the sections (A Freguesia, A Junta,
 * Serviços…) with the page of each section first, the link to it without
 * JavaScript and its list of every entry, the page of a section without one
 * (/seccao/<slug>), at most eight entries in a submenu with the warning of the
 * dashboard, and the mark of the page of a section, one per section.
 */
class MenuHttpTest extends HttpTestCase {

/**
 * Host of the freguesia.
 *
 * @var string
 */
    private const HOST = 'menu.localhost';

/**
 * Password of the account.
 *
 * @var string
 */
    private const PASSWORD = 'uma-palavra-passe-longa';

/**
 * The freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * A freguesia with pages, services, the junta's modules and the news, and a
 * staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('menu', ['name' => 'Freguesia de Vale Menu']);
        $this->setFeatures($this->_tenant, ['pages' => true, 'services' => true, 'giveaways' => true, 'orgaos' => true, 'meetings' => true, 'documents' => true, 'news' => true, 'events' => true, 'requests' => true, 'directory' => true, 'streets' => true]);
        $this->withTenant($this->_tenant, function () {
            $pages = TableRegistry::get('Pages.Pages');
            $pages->save(['title' => 'A freguesia', 'slug' => 'a-freguesia', 'body' => 'Texto.', 'published' => 1, 'menu_section' => 'freguesia']);
            $pages->save(['title' => 'A junta', 'slug' => 'a-junta', 'body' => 'Texto.', 'published' => 1, 'menu_section' => 'junta']);
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@menu.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::JUNTA_ADMIN, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Each section links to its page (the menu without JavaScript), with the
 * submenu of plain links under it, the page of the section first; that page
 * lists every entry; a section without one has its page here.
 *
 * @return void
 */
    public function testSections(): void {
        $this->get(self::HOST, '/');
        $body = $this->body();
        $this->assertStringContainsString('<a href="/paginas/a-freguesia" class="site-menu-link site-menu-section" data-submenu="submenu-freguesia">A Freguesia</a>', $body);
        $this->assertStringContainsString('<a href="/paginas/a-junta" class="site-menu-link site-menu-section" data-submenu="submenu-junta">A Junta</a>', $body);
        $this->assertStringContainsString('<a href="/servicos" class="site-menu-link site-menu-section" data-submenu="submenu-services">Serviços</a>', $body);
        $this->assertStringContainsString('<a href="/seccao/noticias-e-agenda" class="site-menu-link site-menu-section" data-submenu="submenu-news">Notícias e Agenda</a>', $body);
        $this->assertStringContainsString('<li class="is-overview"><a href="/paginas/a-junta">Sobre a junta</a></li>', $body);
        $this->assertStringContainsString('<li class="is-overview"><a href="/servicos">Todos os serviços</a></li>', $body);
        $this->assertDoesNotMatchRegularExpression('/role="menu(item)?"|aria-haspopup/', $body);
        $this->assertMatchesRegularExpression('#submenu-junta">\s*<li class="is-overview"><a href="/paginas/a-junta">Sobre a junta</a></li>\s*<li><a href="/orgaos">Órgãos da freguesia</a></li>\s*<li><a href="/reunioes">Reuniões e sessões</a></li>\s*<li><a href="/documentos">Documentos</a></li>#', $body);
        $this->assertMatchesRegularExpression('#<li><a href="/dar-e-receber">Dar e receber</a></li>\s*</ul>\s*</div>\s*</li>\s*<li>\s*<div class="site-menu-group" data-menu-group>\s*<a href="/seccao/noticias-e-agenda"#', $body, '«Dar e receber» is in Serviços.');

        $this->get(self::HOST, '/paginas/a-junta');
        $this->assertMatchesRegularExpression('#<nav aria-label="Nesta secção" class="section-links">.*<a href="/orgaos">Órgãos da freguesia</a>.*<a href="/reunioes">Reuniões e sessões</a>.*<a href="/documentos">Documentos</a>#s', $this->body());
        $this->get(self::HOST, '/servicos');
        $this->assertMatchesRegularExpression('#class="section-links">.*<a href="/dar-e-receber">Dar e receber</a>#s', $this->body());
        $this->assertStringNotContainsString('class="section-links">' . "\n" . '    <h2 class="text-l-bold text-neutral-900">Nesta secção</h2>' . "\n" . '    <ul>' . "\n" . '        <li><a href="/servicos"', $this->body(), 'Not itself.');

        $this->get(self::HOST, '/seccao/noticias-e-agenda');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('<li aria-current="page">Notícias e Agenda</li>', $this->body());
        $this->assertMatchesRegularExpression('#class="section-links">.*<a href="/noticias">Notícias</a>.*<a href="/agenda">Agenda</a>#s', $this->body());
        $this->get(self::HOST, '/seccao/nada');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * At most eight entries in a submenu: the others stay on the page of the
 * section, and the dashboard says which.
 *
 * @return void
 */
    public function testAtMostEightEntries(): void {
        $this->withTenant($this->_tenant, function () {
            foreach (range(1, 9) as $number) {
                TableRegistry::get('Pages.Pages')->save(['title' => sprintf('Página %02d', $number), 'slug' => 'pagina-' . $number, 'body' => 'Texto.', 'published' => 1]);
            }
        });

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<a href="/paginas/pagina-6">Página 06</a>', $this->body());
        $this->assertStringNotContainsString('<a href="/paginas/pagina-7">', $this->body());
        $this->get(self::HOST, '/paginas/a-freguesia');
        $this->assertStringContainsString('<a href="/paginas/pagina-9">Página 09</a>', $this->body(), 'The page of the section lists every entry.');

        $this->_login();
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('O menu «A Freguesia» tem 11 entradas, mais do que 8: ficam de fora «Página 07», «Página 08», «Página 09»', $this->body());
    }

/**
 * A page made the page of a section takes the mark from the one that had it.
 *
 * @return void
 */
    public function testOnePagePerSection(): void {
        $this->_login();
        $this->get(self::HOST, '/gestao/paginas/nova');
        $this->assertStringContainsString('Página de uma secção do menu', $this->body());
        $this->post(self::HOST, '/gestao/paginas/nova', ['page__main' => ['title' => 'Quem somos', 'body' => 'Texto.', 'published' => '1', 'menu_section' => 'junta']]);
        $this->assertSame(303, $this->statusCode());
        $sections = $this->withTenant($this->_tenant, fn () => array_map(fn ($page): array => ['slug' => $page->slug, 'menu_section' => $page->menu_section], TableRegistry::get('Pages.Pages')->find()->order(['Pages.id' => 'ASC'])->toArray()));
        $this->assertSame([['slug' => 'a-freguesia', 'menu_section' => 'freguesia'], ['slug' => 'a-junta', 'menu_section' => null], ['slug' => 'quem-somos', 'menu_section' => 'junta']], $sections);

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('data-submenu="submenu-junta"', $this->body());
        $this->assertStringContainsString('<li class="is-overview"><a href="/paginas/quem-somos">Sobre a junta</a></li>', $this->body());
        $this->assertStringContainsString('<li><a href="/paginas/a-junta">A junta</a></li>', $this->body(), 'Without the mark, at the end of A Freguesia.');
    }

/**
 * Signs in the administrator of the junta.
 *
 * @return void
 */
    private function _login(): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@menu.example', 'password' => self::PASSWORD]]);
    }

}
