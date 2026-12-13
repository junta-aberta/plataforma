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
 * At most seven top entries: "Início" and MAX_GROUPS groups, each with the
 * path of its own page; at most eight entries in a submenu.
 *
 * @return void
 */
    public function testAtMostSevenTopEntries(): void {
        $this->assertLessThanOrEqual(PublicMenu::MAX_GROUPS, count(PublicMenu::GROUPS));
        $this->assertSame(6, PublicMenu::MAX_GROUPS);
        $this->assertSame(array_keys(PublicMenu::GROUPS), array_keys(PublicMenu::SLUGS));
        $this->assertSame(8, PublicMenu::MAX_ENTRIES);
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
