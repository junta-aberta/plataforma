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
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The public site through real requests: the menu grouped by subject (only
 * with the enabled modules), the main tasks and the regions of the home page,
 * no repeated identity, the images of the news and when a notice happens.
 */
class PublicSiteHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'site.localhost';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with a coat of arms, opening hours and contacts.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('site', [
            'name' => 'Freguesia do Site',
            'phone' => '200 000 000',
            'email' => 'geral@site.example',
            'opening_hours' => [1 => [['09:00', '17:00']], 2 => [['09:00', '17:00']]],
        ]);
    }

/**
 * The groups follow the enabled modules: a group with one entry is a link, one
 * with several links to the page of its section (a disclosure button with
 * JavaScript) over its list; the pages are entries of "A Freguesia", never a
 * top entry; at most seven top entries; the current page is marked.
 *
 * @return void
 */
    public function testMenuGroupedBySubject(): void {
        $this->setFeatures($this->_tenant, ['news' => true, 'issues' => true, 'pages' => true, 'orgaos' => true]);
        $this->_save('Pages.Pages', [['title' => 'História', 'slug' => 'historia', 'body' => 'Texto.', 'published' => 1]]);

        $this->get(self::HOST, '/noticias');
        $menu = $this->_menu();
        $this->assertStringContainsString('<a href="/paginas/historia" class="site-menu-link">A Freguesia</a>', $menu);
        $this->assertStringContainsString('<a href="/orgaos" class="site-menu-link">A Junta</a>', $menu);
        $this->assertStringNotContainsString('href="/paginas"', $menu, '"Páginas" is not an entry.');
        // One entry each: plain links with the group's name.
        $this->assertStringContainsString('href="/noticias" class="site-menu-link" aria-current="page">Notícias e Agenda</a>', $menu);
        $this->assertStringContainsString('href="/ocorrencias" class="site-menu-link">Ocorrências</a>', $menu);
        // Disabled modules: no group.
        $this->assertStringNotContainsString('Serviços', $menu);
        $this->assertStringNotContainsString('Contacto', $menu);

        $this->setFeatures($this->_tenant, ['notices' => true, 'events' => true, 'services' => true, 'requests' => true, 'directory' => true, 'documents' => true, 'streets' => true]);
        $this->get(self::HOST, '/agenda');
        $menu = $this->_menu();
        $this->assertSame(7, substr_count($menu, 'class="site-menu-link'), 'Início and the six groups.');
        $this->assertStringContainsString('<a href="/seccao/noticias-e-agenda" class="site-menu-link site-menu-section is-current" data-submenu="submenu-news">Notícias e Agenda</a>', $menu);
        $this->assertStringContainsString('<a href="/agenda" aria-current="page">Agenda</a>', $menu);
        $this->assertStringContainsString('<a href="/servicos" class="site-menu-link">Serviços</a>', $menu, 'The atestados are services: one entry.');
        $this->assertStringContainsString('<a href="/seccao/a-junta" class="site-menu-link site-menu-section" data-submenu="submenu-junta">A Junta</a>', $menu, 'Órgãos and Documentos, without a page of the section.');
        $this->assertStringContainsString('<a href="/seccao/contacto" class="site-menu-link site-menu-section" data-submenu="submenu-contact">Contacto</a>', $menu);
        $this->assertStringContainsString('href="/diretorio"', $menu);
    }

/**
 * The home page starts with the tasks of the enabled modules; the name, the
 * coat of arms, the opening hours and the contacts are only in the header and
 * footer; the useful contacts of the directory are a link at the end
 * («Conheça a junta», large, when the page has little else).
 *
 * @return void
 */
    public function testHomePage(): void {
        $this->setFeatures($this->_tenant, ['issues' => true, 'requests' => true, 'directory' => true]);
        $this->_save('Directory.DirectoryEntries', [['category' => 'pharmacy', 'name' => 'Farmácia do Site', 'phone' => '200 000 010', 'on_home' => 1, 'published' => 1]]);

        $this->get(self::HOST, '/');
        $body = $this->body();
        $this->assertStringContainsString('id="home-tasks"', $body);
        $this->assertStringContainsString('href="/ocorrencias/nova" class="link-card"', $body);
        $this->assertStringContainsString('href="/contacto" class="link-card"', $body);
        $this->assertStringNotContainsString('Pedir um atestado', $body, 'Disabled module: no task.');
        $this->assertLessThan(strpos($body, '<a href="/diretorio" class="link-card'), strpos($body, 'id="home-tasks"'));
        $this->assertStringContainsString('<h2 id="home-links" class="home-links-title">Conheça a junta</h2>', $body, 'No content blocks: the large cards.');
        $this->assertStringContainsString('Farmácias, bombeiros, GNR, centro de saúde e emergência.', $body);
        $this->assertStringNotContainsString('Farmácia do Site', $body);
        // Without notices nor a cover photo: the illustration, no caption.
        $this->assertStringContainsString('<section aria-labelledby="home-tasks" class="home-hero">', $body);
        $this->assertStringContainsString('class="home-hero-illustration" aria-hidden="true"', $body);
        $this->assertStringNotContainsString('home-hero-caption', $body);

        $this->assertSame(1, substr_count($body, 'Atendimento na junta'));
        $this->assertSame(1, substr_count($body, 'href="mailto:geral@site.example"'));
        $this->assertStringContainsString('Chamada para a rede fixa nacional', $body);
        $this->assertSame(1, substr_count($body, '<h1'));
        // Without a coat of arms, the icons of the platform (also for the home screen of phones).
        $this->assertStringContainsString('<link rel="apple-touch-icon" sizes="180x180" href="/platform/simbolo-favicon-180.png">', $body);
        $this->assertStringContainsString('<link rel="icon" type="image/png" sizes="32x32" href="/platform/simbolo-favicon-32.png">', $body);
        $this->assertStringContainsString('O que precisa de tratar?', $body);

        $this->setFeatures($this->_tenant, ['issues' => false, 'requests' => false, 'directory' => false]);
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('class="link-card"', $this->body());
        $this->assertStringNotContainsString('O que precisa de tratar?', $this->body(), 'No tasks: the title is the name.');
    }

/**
 * The junta's special days of the next week in the notices of the next days,
 * at the top of the home page: «Horário alterado» with the hours or «Junta
 * encerrada» with when it reopens, by start with the urgent notices (one in
 * force without a date comes first), only on its own site; today's first in
 * the footer, marked «Hoje».
 *
 * @return void
 */
    public function testSpecialDaysNotice(): void {
        $everyDay = array_fill_keys([1, 2, 3, 4, 5, 6, 7], [['09:00', '17:00']]);
        $tenant = $this->createTenant('especial', ['name' => 'Freguesia Especial', 'opening_hours' => $everyDay]);
        $other = $this->createTenant('outra', ['name' => 'Freguesia Outra', 'opening_hours' => $everyDay]);
        $today = new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon'));
        $this->withTenant($tenant, function () use ($tenant, $today) {
            $hours = $tenant->openingHours();
            $hours->saveSpecialDay($today->format('Y-m-d'), 'Formação do pessoal', [['09:00', '12:30']]);
            $hours->saveSpecialDay($today->modify('+2 days')->format('Y-m-d'), 'Férias do assistente técnico', []);
            TableRegistry::get('Notices.Notices')->save(['title' => 'Corte de água', 'urgent' => 1]);
        });
        $this->setFeatures($tenant, ['notices' => true]);

        $this->get('especial.localhost', '/');
        $body = $this->body();
        $this->assertNotFalse(strpos($body, 'id="home-notices"'));
        $strip = substr($body, (int)strpos($body, 'id="home-notices"'), 3000);
        $this->assertStringContainsString('3 avisos para os próximos dias', $strip);
        $this->assertStringContainsString('<p class="notice-strip-kind is-hours">Horário alterado</p>', $strip);
        $this->assertStringContainsString('<p class="notice-strip-kind is-hours">Junta encerrada</p>', $strip);
        $this->assertStringContainsString('<a href="#horario">Férias do assistente técnico. Reabre ', $strip);
        $this->assertStringContainsString('<a href="#horario">Formação do pessoal</a>', $strip);
        $this->assertStringContainsString('<time datetime="' . $today->format('Y-m-d') . '">Hoje, ' . (int)$today->format('j') . ' ', $strip);
        $this->assertStringContainsString(', 9h00–12h30</time>', $strip);
        $this->assertStringNotContainsString('role="alert"', $strip);
        $this->assertLessThan(strpos($body, 'id="home-tasks"'), strpos($body, 'id="home-notices"'));
        // By start: in force without a date first, then today, then the closure.
        $this->assertStringContainsString('<p class="notice-strip-when">Em vigor</p>', $strip);
        $this->assertLessThan(strpos($strip, 'Horário alterado'), strpos($strip, 'Aviso urgente'));
        $this->assertLessThan(strpos($strip, 'Junta encerrada'), strpos($strip, 'Horário alterado'));
        $this->assertStringContainsString('<li class="is-today"><strong>Hoje, <time datetime="' . $today->format('Y-m-d') . '">', $body);

        $this->get('outra.localhost', '/');
        $this->assertStringNotContainsString('home-notices', $this->body());
        $this->assertStringNotContainsString('Férias do assistente técnico', $this->body());
        $this->assertSame('Freguesia Outra', (string)$other->name);
    }
/**
 * "Próximos dias na freguesia": events and notices with a date, by date, with
 * their kind; hidden when nothing is coming.
 *
 * @return void
 */
    public function testUpcomingDays(): void {
        $this->setFeatures($this->_tenant, ['events' => true, 'notices' => true]);
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('id="home-upcoming"', $this->body());

        $this->_save('Events.Events', [
            ['title' => 'Feira anual', 'starts_at' => '2099-03-13 10:00:00', 'ends_at' => '2099-03-13 19:00:00', 'location' => 'Largo da Junta'],
            ['title' => 'Festa passada', 'starts_at' => '2001-01-01 10:00:00'],
        ]);
        $this->_save('Notices.Notices', [
            ['title' => 'Corte de água', 'occurs_from' => '2099-03-04 09:00:00', 'occurs_until' => '2099-03-04 13:00:00'],
            ['title' => 'Aviso sem data'],
            ['title' => 'Aviso futuro', 'occurs_from' => '2099-03-01 09:00:00', 'starts_at' => '2099-02-01 00:00:00'],
        ]);

        $this->get(self::HOST, '/');
        $body = $this->body();
        $this->assertStringContainsString('id="home-upcoming"', $body);
        $this->assertLessThan(strpos($body, 'Feira anual'), strpos($body, 'Corte de água'), 'By date.');
        $this->assertStringContainsString('<li class="upcoming-item upcoming-notice">', $body);
        $this->assertStringContainsString('Sexta-feira, 10:00–19:00 · Largo da Junta', $body);
        $this->assertStringNotContainsString('Festa passada', $body);
        $this->assertStringNotContainsString('Aviso sem data', $body);
        $this->assertStringNotContainsString('Aviso futuro', $body, 'A notice not published yet.');
        $this->assertStringContainsString('href="/agenda" class="section-head-link"', $body);
    }

/**
 * The account is in the header of every page: "Entrar" without a session,
 * "Balcão digital" with one, whose page has the links of the modules.
 *
 * @return void
 */
    public function testAccountInTheHeader(): void {
        $this->setFeatures($this->_tenant, ['services' => true, 'news' => true]);
        $this->get(self::HOST, '/noticias');
        $this->assertStringContainsString('<a href="/entrar" class="site-general-link header-account">', $this->body());

        $this->withTenant($this->_tenant, function () {
            TableRegistry::get('Auth.Users')->save(['email' => 'ana@site.example', 'name' => 'Ana', 'password_hash' => password_hash('uma frase longa de teste', PASSWORD_DEFAULT), 'active' => 1]);
        });
        $this->get(self::HOST, '/balcao');
        $this->assertSame(302, $this->statusCode(), 'Only with a session.');
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'ana@site.example', 'password' => 'uma frase longa de teste']]);

        $this->get(self::HOST, '/noticias');
        $this->assertStringContainsString('<a href="/balcao" class="site-general-link header-account">', $this->body());
        $this->assertStringNotContainsString('href="/entrar"', $this->body());
        $this->get(self::HOST, '/balcao');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('href="/servicos/pedidos" class="link-card"', $this->body());
        $this->assertStringNotContainsString('href="/atestados" class="link-card"', $this->body(), 'Disabled module.');
        $this->assertStringNotContainsString('href="/gestao"', $this->body(), 'Not a management account.');

        // "Sair": one form, with its hidden field, for the button of the menu
        // and the one of the page (a second form came out empty: 400).
        $this->assertSame(1, substr_count($this->body(), '<form id="form-auth__logout"'));
        $this->assertStringContainsString('name="auth__logout[confirm]"', $this->body());
        $this->assertSame(2, substr_count($this->body(), 'form="form-auth__logout"'), 'The menu and the page.');
        $this->postAjax(self::HOST, '/sair', ['auth__logout' => ['confirm' => '1']]);
        $this->assertSame(201, $this->statusCode());
        $this->get(self::HOST, '/balcao');
        $this->assertSame(302, $this->statusCode(), 'Logged out.');

        // A management account (the president): "Gestão" instead of "Balcão digital".
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->find()->andWhere(['email' => 'ana@site.example'])->first();
            Roles::assign((int)$account->id, Roles::EXECUTIVO, Actor::console(new ConsoleCommand()));
        });
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'ana@site.example', 'password' => 'uma frase longa de teste']]);
        $this->get(self::HOST, '/noticias');
        $this->assertStringContainsString('<a href="/gestao" class="site-general-link header-account">', $this->body());
        $this->assertStringNotContainsString('href="/balcao"', $this->body());
    }

/**
 * A news item with a photo shows its cover in the list and on its page,
 * always with its description, and on the home page beside its title
 * (decorative); one without has none. The latest is the «Destaque» of the
 * home page when there is no highlight, and is not repeated in the list.
 *
 * @return void
 */
    public function testNewsImages(): void {
        $this->setFeatures($this->_tenant, ['news' => true]);
        $this->_save('News.NewsItems', [
            ['title' => 'Com imagem', 'slug' => 'com-imagem', 'status' => 'published', 'published_at' => $this->_utc('-2 days')],
            ['title' => 'Sem imagem', 'slug' => 'sem-imagem', 'status' => 'published', 'published_at' => $this->_utc('-1 day')],
        ]);
        $this->withTenant($this->_tenant, function () {
            $item = TableRegistry::get('News.NewsItems')->find()->where(['NewsItems.slug' => 'com-imagem'])->first();
            TableRegistry::get('Files.Files')->save([
                'uuid' => FileStorage::uuid(), 'store' => FileStorage::PUBLIC, 'path' => 'tenants/1/news/imagem.png', 'category' => 'news', 'name' => 'imagem.png', 'mime' => 'image/png', 'size' => 100,
                'attached_to_model' => 'News.NewsItems', 'attached_to_association' => Photos::ASSOCIATION, 'attached_to_id' => (int)$item->id, 'featured' => 1, 'description' => 'Uma praça',
            ]);
        });

        $this->get(self::HOST, '/');
        $body = $this->body();
        $this->assertMatchesRegularExpression('#<h3 id="home-featured" class="home-featured-title"><a href="/noticias/sem-imagem">Sem imagem</a></h3>#', $body, 'The latest in the «Destaque».');
        $this->assertSame(1, substr_count($body, '>Sem imagem</a>'), 'Not repeated in the list.');
        $this->assertStringContainsString('<img src="/tenants/1/news/imagem.png" alt="" class="home-news-image"', $body);
        $this->assertStringContainsString('<a href="/noticias" class="section-head-link">Todas as notícias', $body);
        $this->get(self::HOST, '/noticias');
        $this->assertSame(1, substr_count($this->body(), 'class="news-item-image"'));
        $this->assertStringContainsString('<img src="/tenants/1/news/imagem.png" alt="Uma praça" class="news-item-image"', $this->body());
        $this->assertStringContainsString('Sem imagem', $this->body());
        $this->get(self::HOST, '/noticias/com-imagem');
        $this->assertStringContainsString('<img src="/tenants/1/news/imagem.png" alt="Uma praça"', $this->body());
        $this->get(self::HOST, '/noticias/sem-imagem');
        $this->assertStringNotContainsString('class="news-hero"', $this->body());
        // The other news item in the side column, its image decorative beside the title.
        $this->assertStringContainsString('<img src="/tenants/1/news/imagem.png" alt="" class="news-aside-image"', $this->body());

        // With its size known: the copies in srcset, the size of the use, the point of interest.
        $this->withTenant($this->_tenant, function () {
            $table = TableRegistry::get('Files.Files');
            $photo = $table->find()->where(['Files.path' => 'tenants/1/news/imagem.png'])->first();
            $photo->set(['width' => 1500, 'height' => 1000, 'metadata' => ['focus_x' => 100, 'focus_y' => 0]]);
            $table->save($photo);
        });
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<img src="/tenants/1/news/imagem-640w.png" srcset="/tenants/1/news/imagem-320w.png 320w, /tenants/1/news/imagem-640w.png 640w, /tenants/1/news/imagem-960w.png 960w, /tenants/1/news/imagem-1280w.png 1280w, /tenants/1/news/imagem.png 1500w" sizes="132px" width="1500" height="1000" alt="" class="home-news-image" style="object-position: 100% 0%" loading="lazy"', $this->body());
    }

/**
 * When a notice happens is shown in evidence (list, page and home page),
 * distinct from the period it is published.
 *
 * @return void
 */
    public function testNoticeOccurrence(): void {
        $this->setFeatures($this->_tenant, ['notices' => true]);
        $this->_save('Notices.Notices', [
            ['title' => 'Corte de água', 'urgent' => 1, 'occurs_from' => '2099-03-04 09:00:00', 'occurs_until' => '2099-03-04 13:00:00', 'ends_at' => '2099-03-04 13:00:00'],
            ['title' => 'Aviso sem data', 'urgent' => 0],
        ]);

        $this->get(self::HOST, '/avisos');
        $this->assertStringContainsString('<span class="font-bold">Quando:</span> <time datetime="2099-03-04T09:00:00+00:00">4 de março de 2099, das 09:00 às 13:00</time>', $this->body());
        $this->assertSame(1, substr_count($this->body(), 'class="notice-when"'));
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<p class="notice-strip-when"><time datetime="2099-03-04T09:00:00+00:00">Quarta, 4 mar. 2099, 9h00–13h00</time></p>', $this->body());
        $this->assertSame(1, substr_count($this->body(), 'class="notice-strip-when"'));
        $this->assertLessThan(strpos($this->body(), 'id="home-tasks"') ?: PHP_INT_MAX, strpos($this->body(), 'id="home-notices"'));

        $id = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Notices.Notices')->find()->where(['Notices.title' => 'Corte de água'])->first()->id);
        $this->get(self::HOST, '/avisos/' . $id);
        $this->assertStringContainsString('4 de março de 2099, das 09:00 às 13:00', $this->body());
        $this->assertStringContainsString('disponível até', $this->body());
    }

/**
 * The menu of the page shown.
 *
 * @return string HTML of the <nav>.
 */
    private function _menu(): string {
        $this->assertSame(1, preg_match('#<nav aria-label="Principal".*?</nav>#s', $this->body(), $match));

        return $match[0];
    }

/**
 * Saves rows of a table in the test tenant.
 *
 * @param string $table Table (plugin.Table).
 * @param array<int, array> $rows Rows.
 * @return void
 */
    private function _save(string $table, array $rows): void {
        $this->withTenant($this->_tenant, function () use ($table, $rows) {
            foreach ($rows as $row) {
                $this->assertNotFalse(TableRegistry::get($table)->save($row));
            }
        });
    }

/**
 * A moment relative to now, in UTC, as stored.
 *
 * @param string $modifier Relative time ("-1 day").
 * @return string
 */
    private function _utc(string $modifier): string {
        return (new DateTimeImmutable($modifier, new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }

}
