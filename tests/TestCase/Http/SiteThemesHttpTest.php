<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\Seed;
use App\Core\Theme\SiteThemes;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Every style of the site supports every module: with the demonstration
 * freguesia (every module, with content), each style shows the same sections on
 * the home page and opens every page of the menu.
 */
class SiteThemesHttpTest extends HttpTestCase {

/**
 * Host of the demonstration in this test.
 *
 * @var string
 */
    private const HOST = 'temas.localhost';

/**
 * The same home page sections, in the same fixed order, and menu pages in
 * every style.
 *
 * @return void
 */
    public function testEveryStyleSupportsEveryModule(): void {
        $io = new Io(new Output('php://memory'), new Output('php://memory'));
        $this->assertSame(0, (new Seed())->execute(new Arguments([], ['domain' => self::HOST], ['file']), $io));
        $tenants = TableRegistry::get('Tenancy.Tenants');
        $tenant = $tenants->find()->where(['Tenants.domain' => self::HOST])->first();
        $this->assertNotNull($tenant);

        $expectedSections = null;
        $menuPages = null;
        foreach (array_keys(SiteThemes::THEMES) as $theme) {
            $tenants->updateAll(['site_theme' => $theme], ['id' => (int)$tenant->id]);
            $this->get(self::HOST, '/');
            $this->assertSame(200, $this->statusCode(), $theme);
            $this->assertStringContainsString('class="site site-theme-' . $theme . ' ', $this->body());
            $this->assertStringContainsString('O que precisa de tratar?', $this->body(), $theme);

            preg_match_all('#<h2[^>]*>(.*?)</h2>#s', $this->body(), $headings);
            preg_match_all('#<a href="([^"]+)" class="task-card">#', $this->body(), $tasks);
            $sections = ['headings' => array_map('strip_tags', $headings[1]), 'tasks' => $tasks[1]];
            if ($expectedSections === null) {
                $expectedSections = $sections;
                $this->assertGreaterThanOrEqual(6, count($sections['headings']), 'The demonstration should show the sections of its modules.');
                $this->assertNotEmpty($sections['tasks']);
                // The fixed order of the home page, the same for every junta.
                $order = ['O que vem aí', 'Notícias', 'O que a junta tem feito', 'Documentos e editais', 'Galeria', 'Encontre também'];
                $this->assertSame($order, array_values(array_intersect(array_map('trim', $sections['headings']), $order)));
                $this->assertStringNotContainsString('Conheça a junta', $this->body(), 'Enough content: the compact links.');
                $menuPages = $this->_menuPages($this->body());
                $this->assertGreaterThanOrEqual(10, count($menuPages));
            }
            $this->assertSame($expectedSections, $sections, 'Style ' . $theme . ' shows other sections.');

            foreach ($menuPages as $page) {
                $this->get(self::HOST, $page);
                $this->assertSame(200, $this->statusCode(), 'Style ' . $theme . ', page ' . $page);
                $this->assertStringContainsString('class="site site-theme-' . $theme . ' ', $this->body());
            }
        }
    }

/**
 * The pages of the main menu (links and the entries of the groups).
 *
 * @param string $html Home page.
 * @return array<int, string>
 */
    private function _menuPages(string $html): array {
        $start = strpos($html, '<nav aria-label="Principal"');
        $end = strpos($html, '</nav>', (int)$start);
        $this->assertNotFalse($start);
        preg_match_all('#href="(/[^"]*)"#', substr($html, (int)$start, (int)$end - (int)$start), $links);

        return array_values(array_unique($links[1]));
    }

}
