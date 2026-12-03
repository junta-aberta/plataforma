<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Navigation;

use App\Core\Navigation\PublicMenu;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * The groups of the public menu and the mark of the current entry.
 */
class PublicMenuTest extends TestCase {

/**
 * At most six top entries: "Início" and MAX_GROUPS groups.
 *
 * @return void
 */
    public function testAtMostSixTopEntries(): void {
        $this->assertLessThanOrEqual(PublicMenu::MAX_GROUPS, count(PublicMenu::GROUPS));
        $this->assertSame(5, PublicMenu::MAX_GROUPS);
    }

/**
 * An entry is current on its own page and on the pages inside it, never on a
 * page that only starts with the same letters.
 *
 * @return void
 */
    public function testCurrentEntry(): void {
        $this->assertTrue(PublicMenu::isCurrent('/noticias', '/noticias'));
        $this->assertTrue(PublicMenu::isCurrent('/noticias', '/noticias/feira-de-natal'));
        $this->assertTrue(PublicMenu::isCurrent('/noticias', '/noticias?page=2'));
        $this->assertFalse(PublicMenu::isCurrent('/servicos', '/servicos-sociais'));
        $this->assertFalse(PublicMenu::isCurrent('/noticias', '/'));
        $this->assertFalse(PublicMenu::isCurrent('/noticias', ''));
    }

/**
 * An entry of an unknown group is a programming error.
 *
 * @return void
 */
    public function testUnknownGroup(): void {
        $this->expectException(LogicException::class);
        PublicMenu::add('pages', 'pages', 10, 'Páginas', '/paginas');
    }

}
