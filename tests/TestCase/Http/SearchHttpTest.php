<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Search through real requests: only public content, only of the enabled
 * modules and of the request's tenant, by type, with every word required and
 * the LIKE wildcards taken literally.
 */
class SearchHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'pesquisa.localhost';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * A tenant with news (published and a draft), a page and a directory entry;
 * another tenant with a news item with the same words.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('pesquisa');
        $this->setFeatures($this->_tenant, ['news' => true, 'pages' => true, 'directory' => true, 'events' => false]);
        $this->withTenant($this->_tenant, function () {
            $news = TableRegistry::get('News.NewsItems');
            $news->save(['title' => 'Feira de Natal no largo', 'slug' => 'feira-natal', 'summary' => 'Bancas e música.', 'body' => 'Texto.', 'status' => 'published', 'published_at' => '2026-11-01 10:00:00']);
            $news->save(['title' => 'Feira de Natal (rascunho)', 'slug' => 'feira-rascunho', 'body' => 'Texto.', 'published_at' => null]);
            TableRegistry::get('Pages.Pages')->save(['title' => 'História', 'slug' => 'historia', 'body' => 'A feira anual começou em 1900.', 'published' => 1]);
            TableRegistry::get('Directory.DirectoryEntries')->save(['category' => 'pharmacy', 'name' => 'Farmácia da Feira', 'phone' => '200 000 010', 'published' => 1]);
            TableRegistry::get('Events.Events')->save(['title' => 'Feira escondida', 'starts_at' => '2099-01-01 10:00:00']);
        });
        $other = $this->createTenant('pesquisa-outra');
        $this->setFeatures($other, ['news' => true]);
        $this->withTenant($other, fn () => TableRegistry::get('News.NewsItems')->save(['title' => 'Feira da outra freguesia', 'slug' => 'feira-outra', 'body' => 'Texto.', 'status' => 'published', 'published_at' => '2026-11-01 10:00:00']));
    }

/**
 * Results by type; drafts, disabled modules and other tenants never appear.
 *
 * @return void
 */
    public function testSearch(): void {
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('action="/pesquisa" role="search"', $this->body());

        $this->get(self::HOST, '/pesquisa?q=feira');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('href="/noticias/feira-natal"', $body);
        $this->assertStringContainsString('href="/paginas/historia"', $body);
        $this->assertStringContainsString('Farmácia da Feira', $body);
        $this->assertStringNotContainsString('rascunho', $body);
        $this->assertStringNotContainsString('Feira escondida', $body);
        $this->assertStringNotContainsString('outra freguesia', $body);

        // Every word is required; a type narrows the search.
        $this->get(self::HOST, '/pesquisa?q=feira+natal');
        $this->assertStringContainsString('Feira de Natal no largo', $this->body());
        $this->assertStringNotContainsString('Farmácia da Feira', $this->body());
        $this->get(self::HOST, '/pesquisa?q=feira&tipo=diretorio');
        $this->assertStringContainsString('Farmácia da Feira', $this->body());
        $this->assertStringNotContainsString('Feira de Natal no largo', $this->body());

        // Wildcards are literal; a single letter is not a search.
        $this->get(self::HOST, '/pesquisa?q=%25%25');
        $this->assertStringContainsString('Não encontrámos nada', $this->body());
        $this->get(self::HOST, '/pesquisa?q=f');
        $this->assertStringContainsString('Escreva pelo menos duas letras.', $this->body());
    }

}
