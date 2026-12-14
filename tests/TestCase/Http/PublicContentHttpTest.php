<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Public pages of the content modules (news, notices, events, pages) through
 * real requests: what is public and what is not (drafts, future, expired,
 * unpublished), detail pages and 404s, pagination, the sections of the home
 * page, escaping, and the content of another tenant.
 */
class PublicContentHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'conteudo.localhost';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with every content feature.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('conteudo', ['name' => 'Freguesia de Conteúdo Teste']);
        $this->setFeatures($this->_tenant, ['news' => true, 'notices' => true, 'events' => true, 'pages' => true]);
    }

/**
 * Only published news are listed; a private one opens only by its address;
 * drafts, news waiting for review, scheduled ones and the trash give 404. The
 * formatted text is cleaned (no scripts nor event attributes).
 *
 * @return void
 */
    public function testNewsListAndDetail(): void {
        $this->_save('News.NewsItems', [
            ['title' => 'Notícia publicada', 'slug' => 'publicada', 'summary' => 'Resumo <b>em</b> texto', 'body' => '<p>Primeiro parágrafo.</p><p onclick="x()">Segundo <script>alert(1)</script><em>parágrafo</em>.</p><h2>Um título</h2><ol><li data-list="bullet">Ponto</li></ol>', 'status' => 'published', 'published_at' => $this->_utc('-1 day')],
            ['title' => 'Rascunho', 'slug' => 'rascunho', 'published_at' => null],
            ['title' => 'Por rever', 'slug' => 'por-rever', 'status' => 'pending', 'published_at' => $this->_utc('-1 day')],
            ['title' => 'Notícia futura', 'slug' => 'futura', 'status' => 'published', 'published_at' => $this->_utc('+1 day')],
            ['title' => 'Notícia privada', 'slug' => 'privada', 'status' => 'private', 'published_at' => $this->_utc('-1 day')],
            ['title' => 'No lixo', 'slug' => 'no-lixo', 'status' => 'published', 'published_at' => $this->_utc('-1 day'), 'trashed_at' => $this->_utc('-1 hour')],
        ]);

        $this->get(self::HOST, '/noticias');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('href="/noticias/publicada"', $this->body());
        foreach (['Rascunho', 'Por rever', 'Notícia futura', 'Notícia privada', 'No lixo'] as $title) {
            $this->assertStringNotContainsString($title, $this->body(), $title);
        }
        $this->assertStringContainsString('Resumo &lt;b&gt;em&lt;/b&gt; texto', $this->body());

        $this->get(self::HOST, '/noticias/publicada');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('<p>Primeiro parágrafo.</p><p>Segundo <em>parágrafo</em>.</p><h2>Um título</h2><ul><li>Ponto</li></ul>', $this->body());
        $this->assertStringNotContainsString('alert(1)', $this->body());
        $this->assertStringContainsString('<title>Notícia publicada · Freguesia de Conteúdo Teste</title>', $this->body());

        $this->get(self::HOST, '/noticias/privada');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Notícia privada', $this->body());

        foreach (['/noticias/rascunho', '/noticias/por-rever', '/noticias/futura', '/noticias/no-lixo', '/noticias/nao-existe'] as $path) {
            $this->get(self::HOST, $path);
            $this->assertSame(404, $this->statusCode(), $path);
        }
    }

/**
 * The categories filter the list (?categoria=<slug>); an unknown one gives
 * 404. The category of a news item is shown on its page.
 *
 * @return void
 */
    public function testNewsCategories(): void {
        $categories = $this->withTenant($this->_tenant, function () {
            $table = TableRegistry::get('News.NewsCategories');

            return [
                'obras' => (int)$table->save(['name' => 'Obras', 'slug' => 'obras', 'position' => 1])->id,
                'ambiente' => (int)$table->save(['name' => 'Ambiente', 'slug' => 'ambiente', 'position' => 2])->id,
            ];
        });
        $this->_save('News.NewsItems', [
            ['title' => 'Passeio novo', 'slug' => 'passeio', 'status' => 'published', 'published_at' => $this->_utc('-1 day'), 'category_id' => $categories['obras']],
            ['title' => 'Recolha de monos', 'slug' => 'monos', 'status' => 'published', 'published_at' => $this->_utc('-2 days'), 'category_id' => $categories['ambiente']],
        ]);

        $this->get(self::HOST, '/noticias');
        $this->assertStringContainsString('href="/noticias?categoria=obras"', $this->body());
        $this->assertStringContainsString('Passeio novo', $this->body());
        $this->assertStringContainsString('Recolha de monos', $this->body());

        $this->get(self::HOST, '/noticias?categoria=obras');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Passeio novo', $this->body());
        $this->assertStringNotContainsString('Recolha de monos', $this->body());
        $this->assertStringContainsString('<h1 class="text-2xl-bold text-neutral-900">Notícias: Obras</h1>', $this->body());

        $this->get(self::HOST, '/noticias?categoria=nao-existe');
        $this->assertSame(404, $this->statusCode());

        $this->get(self::HOST, '/noticias/passeio');
        $this->assertStringContainsString('<a class="link-standalone" href="/noticias?categoria=obras">Obras</a>', $this->body());
    }

/**
 * 10 news per page; the second page has the rest, a page beyond the last gives 404.
 *
 * @return void
 */
    public function testNewsPagination(): void {
        $items = [];
        for ($number = 1; $number <= 12; $number++) {
            $items[] = ['title' => sprintf('Notícia %02d', $number), 'slug' => 'noticia-' . $number, 'status' => 'published', 'published_at' => $this->_utc(sprintf('-%d hours', $number))];
        }
        $this->_save('News.NewsItems', $items);

        $this->get(self::HOST, '/noticias');
        $this->assertStringContainsString('Notícia 01', $this->body());
        $this->assertStringContainsString('Notícia 10', $this->body());
        $this->assertStringNotContainsString('Notícia 11', $this->body());
        $this->assertStringContainsString('href="/noticias" aria-current="page" class="pagination-page"><span class="sr-only">Página </span>1</a>', $this->body());
        $this->assertStringContainsString('href="/noticias?page=2"', $this->body());

        $this->get(self::HOST, '/noticias?page=2');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Notícia 12', $this->body());
        $this->assertStringContainsString('href="/noticias" rel="prev"', $this->body());

        $this->get(self::HOST, '/noticias?page=3');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Notices in force are listed (urgent first); expired and future ones are not.
 * Urgent notices in force are at the top of the home page, which hides the
 * section when there are none.
 *
 * @return void
 */
    public function testNoticesAndUrgentNoticesOnTheHomePage(): void {
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('id="home-notices"', $this->body(), 'No urgent notices: no section.');

        $this->_save('Notices.Notices', [
            ['title' => 'Aviso normal', 'urgent' => 0, 'starts_at' => $this->_utc('-2 days')],
            ['title' => 'Corte de água', 'urgent' => 1, 'starts_at' => $this->_utc('-1 day'), 'ends_at' => $this->_utc('+1 day')],
            ['title' => 'Aviso expirado', 'urgent' => 1, 'ends_at' => $this->_utc('-1 hour')],
            ['title' => 'Aviso futuro', 'urgent' => 0, 'starts_at' => $this->_utc('+1 day')],
        ]);

        $this->get(self::HOST, '/avisos');
        $this->assertSame(200, $this->statusCode());
        $this->assertLessThan(strpos($this->body(), 'Aviso normal'), strpos($this->body(), 'Corte de água'), 'Urgent first.');
        $this->assertStringNotContainsString('Aviso expirado', $this->body());
        $this->assertStringNotContainsString('Aviso futuro', $this->body());

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('id="home-notices"', $this->body());
        $this->assertStringContainsString('Corte de água', $this->body());
        $this->assertStringNotContainsString('Aviso normal', $this->body(), 'Only urgent notices on the home page.');

        $expiredId = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Notices.Notices')->find()->where(['Notices.title' => 'Aviso expirado'])->first()->id);
        $this->get(self::HOST, '/avisos/' . $expiredId);
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The notices of the next days with 1, 3 and 5 of them: the total in the
 * title (singular for one), the nearest three by start, «Todos os avisos»
 * with the total only when some are left out, and all of them on
 * /proximos-avisos. The outages under way or starting in the next
 * Outages.alertHours are among them, the later ones are not.
 *
 * @return void
 */
    public function testNoticeStripWithOneThreeAndFive(): void {
        $this->setFeatures($this->_tenant, ['notices' => true, 'outages' => true]);
        $this->get(self::HOST, '/proximos-avisos');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('De momento não há avisos para os próximos dias.', $this->body());

        $this->_save('Notices.Notices', [
            ['title' => 'Aviso no dia 4', 'urgent' => 1, 'occurs_from' => $this->_utc('+4 days')],
            ['title' => 'Aviso no dia 2', 'urgent' => 1, 'occurs_from' => $this->_utc('+2 days')],
        ]);
        $this->_save('Outages.Outages', [
            ['kind' => 'water', 'area' => 'Rua do Rio', 'starts_at' => $this->_utc('+30 hours'), 'ends_at' => $this->_utc('+34 hours'), 'published' => 1],
            ['kind' => 'electricity', 'area' => 'Rua da Fonte', 'starts_at' => $this->_utc('+60 hours'), 'ends_at' => $this->_utc('+62 hours'), 'published' => 1],
        ]);
        $strip = function (): string {
            $this->get(self::HOST, '/');
            $body = $this->body();
            $start = strpos($body, 'id="home-notices"');
            $this->assertNotFalse($start);

            return substr($body, (int)$start, (int)strpos($body, '</section>', (int)$start) - (int)$start);
        };
        $titles = fn (string $html): array => preg_match_all('#<h3 class="notice-strip-name"><a href="[^"]*">([^<]*)</a></h3>#', $html, $match) ? $match[1] : [];

        // Three: the outage after the next 48 hours is not one of them.
        $html = $strip();
        $this->assertStringContainsString('3 avisos para os próximos dias', $html);
        $this->assertSame(['Rua do Rio', 'Aviso no dia 2', 'Aviso no dia 4'], $titles($html));
        $this->assertStringContainsString('<p class="notice-strip-kind is-urgent">Corte de água</p>', $html);
        $this->assertStringContainsString('>Todos os avisos</a>', $html);
        $this->assertStringNotContainsString('Rua da Fonte', $html);

        // Five: the nearest three, by start, and the total in the link.
        $this->_save('Notices.Notices', [
            ['title' => 'Aviso em vigor', 'urgent' => 1],
            ['title' => 'Aviso no dia 3', 'urgent' => 1, 'occurs_from' => $this->_utc('+3 days')],
            ['title' => 'Aviso normal', 'urgent' => 0, 'occurs_from' => $this->_utc('+1 day')],
        ]);
        $html = $strip();
        $this->assertStringContainsString('5 avisos para os próximos dias', $html);
        $this->assertSame(['Aviso em vigor', 'Rua do Rio', 'Aviso no dia 2'], $titles($html));
        $this->assertStringContainsString('<a href="/proximos-avisos" class="notice-strip-all">Todos os avisos (5)</a>', $html);
        $this->get(self::HOST, '/proximos-avisos');
        $this->assertSame(5, substr_count($this->body(), 'class="notice-strip-item"'));
        $this->assertMatchesRegularExpression('#<h2 class="notice-strip-name"><a href="/cortes\#corte-\d+">Rua do Rio</a></h2>#', $this->body(), 'To the outage on its page.');
        $this->assertStringNotContainsString('Aviso normal', $this->body(), 'Only the urgent notices.');

        // One: singular.
        $this->withTenant($this->_tenant, function () {
            TableRegistry::get('Notices.Notices')->deleteAll(['Notices.urgent' => 1]);
            TableRegistry::get('Outages.Outages')->deleteAll(['Outages.area' => 'Rua da Fonte']);
        });
        $html = $strip();
        $this->assertStringContainsString('1 aviso para os próximos dias', $html);
        $this->assertSame(['Rua do Rio'], $titles($html));
        $this->assertStringContainsString('>Todos os avisos</a>', $html);
    }

/**
 * The agenda lists events that have not ended, soonest first, with the period
 * in pt-PT; past events leave the list but keep their page.
 *
 * @return void
 */
    public function testAgenda(): void {
        $this->_save('Events.Events', [
            ['title' => 'Concerto', 'location' => 'Salão', 'starts_at' => '2099-01-04 21:00:00'],
            ['title' => 'Feira', 'location' => 'Largo', 'starts_at' => '2099-01-02 10:00:00', 'ends_at' => '2099-01-02 19:00:00'],
            ['title' => 'Festa passada', 'starts_at' => $this->_utc('-3 days'), 'ends_at' => $this->_utc('-2 days')],
            ['title' => 'Exposição a decorrer', 'starts_at' => $this->_utc('-1 day'), 'ends_at' => $this->_utc('+1 day')],
        ]);

        $this->get(self::HOST, '/agenda');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringNotContainsString('Festa passada', $body);
        $this->assertLessThan(strpos($body, 'Feira'), strpos($body, 'Exposição a decorrer'));
        $this->assertLessThan(strpos($body, 'Concerto'), strpos($body, 'Feira'));
        $this->assertStringContainsString('2 de janeiro de 2099, das 10:00 às 19:00', $body);
        $this->assertStringContainsString('4 de janeiro de 2099, às 21:00', $body);

        $pastId = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Events.Events')->find()->where(['Events.title' => 'Festa passada'])->first()->id);
        $this->get(self::HOST, '/agenda/' . $pastId);
        $this->assertSame(200, $this->statusCode(), 'A past event keeps its page.');

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('id="home-upcoming"', $this->body());
        $this->assertStringContainsString('Exposição a decorrer', $this->body());
    }

/**
 * The agenda as a month: the events of each local day (one of several days on
 * each of them, with the time on the first), past months too, and only
 * months near the current one.
 *
 * @return void
 */
    public function testAgendaMonth(): void {
        $lisbon = new DateTimeZone('Europe/Lisbon');
        $next = (new DateTimeImmutable('first day of next month', $lisbon))->setTime(0, 0);
        $previous = (new DateTimeImmutable('first day of previous month', $lisbon))->setTime(0, 0);
        $utc = fn (DateTimeImmutable $local): string => $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $this->_save('Events.Events', [
            ['title' => 'Magusto', 'starts_at' => $utc($next->modify('+9 days 15:30')), 'ends_at' => $utc($next->modify('+10 days 18:00'))],
            ['title' => 'Concerto de Natal', 'starts_at' => $utc($next->modify('+14 days 21:00'))],
            ['title' => 'Feira antiga', 'starts_at' => $utc($previous->modify('+4 days 09:00'))],
        ]);

        $this->get(self::HOST, '/agenda?vista=mes&mes=' . $next->format('Y-m'));
        $this->assertSame(200, $this->statusCode(), $this->body());
        $body = $this->body();
        $this->assertStringContainsString('<th scope="col"><abbr title="segunda-feira">Seg</abbr></th>', $body);
        $this->assertSame(2, substr_count($body, '>Magusto</a>') + substr_count($body, '</time> Magusto</a>'), 'On both days.');
        $this->assertSame(1, substr_count($body, '15:30</time> Magusto'), 'The time on the first day only.');
        $this->assertStringContainsString('21:00</time> Concerto de Natal', $body);
        $this->assertStringNotContainsString('Feira antiga', $body);
        $this->assertStringContainsString('aria-current="page">Mês</a>', $body);
        $this->assertStringContainsString('Voltar a este mês', $body);

        $this->get(self::HOST, '/agenda?vista=mes&mes=' . $previous->format('Y-m'));
        $this->assertStringContainsString('09:00</time> Feira antiga', $this->body(), 'A past month keeps its events.');

        $this->get(self::HOST, '/agenda?vista=mes');
        $this->assertStringContainsString('aria-current="date"', $this->body());
        $this->assertStringNotContainsString('Voltar a este mês', $this->body());

        foreach (['2000-01', '2026-13', 'abc'] as $month) {
            $this->get(self::HOST, '/agenda?vista=mes&mes=' . $month);
            $this->assertSame(404, $this->statusCode(), $month);
        }
    }

/**
 * Only published pages are listed and opened.
 *
 * @return void
 */
    public function testPages(): void {
        $this->_save('Pages.Pages', [
            ['title' => 'A freguesia', 'slug' => 'a-freguesia', 'body' => 'História.', 'published' => 1],
            ['title' => 'Página escondida', 'slug' => 'escondida', 'published' => 0],
        ]);

        $this->get(self::HOST, '/paginas');
        $this->assertStringContainsString('href="/paginas/a-freguesia"', $this->body());
        $this->assertStringNotContainsString('Página escondida', $this->body());

        $this->get(self::HOST, '/paginas/a-freguesia');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('<p>História.</p>', $this->body());

        $this->get(self::HOST, '/paginas/escondida');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The content of another tenant is never listed nor opened.
 *
 * @return void
 */
    public function testContentOfAnotherTenant(): void {
        $other = $this->createTenant('outra-conteudo');
        $this->setFeatures($other, ['news' => true, 'events' => true]);
        $this->withTenant($other, function () {
            TableRegistry::get('News.NewsItems')->save(['title' => 'Notícia de outra freguesia', 'slug' => 'de-outra', 'status' => 'published', 'published_at' => $this->_utc('-1 day')]);
            TableRegistry::get('Events.Events')->save(['title' => 'Evento de outra freguesia', 'starts_at' => '2099-01-01 10:00:00']);
        });
        $otherEventId = $this->withTenant($other, fn () => TableRegistry::get('Events.Events')->find()->first()->id);

        $this->get(self::HOST, '/noticias');
        $this->assertStringNotContainsString('Notícia de outra freguesia', $this->body());
        $this->get(self::HOST, '/noticias/de-outra');
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/agenda/' . $otherEventId);
        $this->assertSame(404, $this->statusCode());
        $this->get('outra-conteudo.localhost', '/noticias/de-outra');
        $this->assertSame(200, $this->statusCode());
    }

/**
 * Saves rows of a content table in the test tenant.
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
