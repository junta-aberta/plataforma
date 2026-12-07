<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Content;

use App\Core\Content\RichText;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantContext;
use PHPUnit\Framework\TestCase;

/**
 * The formatted text of the contents: only the fixed list of tags and
 * attributes stays; Quill's lists become <ul> and <ol>; plain text becomes
 * paragraphs.
 */
class RichTextTest extends TestCase {

/**
 * What the editor writes is kept; empty lines and other formats go.
 *
 * @return void
 */
    public function testKeepsTheEditorsFormats(): void {
        $html = '<p>Olá <strong>mundo</strong> &amp; <u>sub</u><s>linhado</s></p><p><br></p><h1>Título</h1><h3>Sub</h3>'
            . '<ol><li data-list="bullet">a</li><li data-list="bullet">b</li><li data-list="ordered">c</li></ol>'
            . '<blockquote>Citação</blockquote><p><a href="https://exemplo.pt" target="_blank" rel="noopener">ligação</a> e <a href="/agenda">outra</a></p>';

        $this->assertSame(
            '<p>Olá <strong>mundo</strong> &amp; sublinhado</p><h2>Título</h2><h3>Sub</h3><ul><li>a</li><li>b</li></ul><ol><li>c</li></ol>'
            . '<blockquote>Citação</blockquote><p><a href="https://exemplo.pt">ligação</a> e <a href="/agenda">outra</a></p>',
            RichText::clean($html)
        );
    }

/**
 * Scripts, styles, event attributes, unsafe links and images from outside
 * the tenant's public folder (another site, another tenant, a temporary
 * upload) go; loose text goes into a paragraph.
 *
 * @return void
 */
    public function testRemovesWhatIsNotSafe(): void {
        $html = '<p onclick="x()" style="color:red">x<script>alert(1)</script><a href="javascript:alert(1)">mau</a></p>'
            . '<iframe src="https://e.pt"></iframe><style>p{}</style>solto <em>it</em>'
            . '<img src="https://e.pt/x.png" onerror="x()"><img src="/tenants/3/news/a.jpg" alt="Praça" onerror="x()">'
            . '<img src="/tenants/4/news/b.jpg"><img src="/tenants/3/uploads/tmp/c.jpg"><img src="/tenants/3/uploads/image/ab12c/d.webp" alt="">'
            . '<a href="//e.pt">protocolo relativo</a>';

        $this->assertSame(
            '<p>xmau</p><p>solto <em>it</em><img src="/tenants/3/news/a.jpg" alt="Praça"><img src="/tenants/3/uploads/image/ab12c/d.webp" alt="">protocolo relativo</p>',
            TenantContext::run(new Tenant(['id' => 3]), fn () => RichText::clean($html))
        );
    }

/**
 * Plain text (as the news were before) becomes paragraphs, escaped; the text
 * without its formatting is plain again.
 *
 * @return void
 */
    public function testPlainText(): void {
        $this->assertSame('<p>Linha 1<br>linha 2</p><p>Par 2 &amp; &lt;outro&gt;</p>', RichText::clean("Linha 1\nlinha 2\n\nPar 2 & <outro>"));
        $this->assertSame('', RichText::clean('   '));
        $this->assertSame("Título\nUm parágrafo & mais.\na\nb", RichText::toPlainText('<h2>Título</h2><p>Um parágrafo &amp; mais.</p><ul><li>a</li><li>b</li></ul>'));
    }

}
