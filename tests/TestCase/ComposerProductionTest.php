<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use App\Core\Site\SiteArea;
use PHPUnit\Framework\TestCase;

/**
 * composer.producao.json (the author's installation: the platform and the
 * product site's package) is composer.json plus the site, nothing else, so
 * that a change to composer.json is never forgotten there.
 */
class ComposerProductionTest extends TestCase {

/**
 * Without the site's repository and requirement, both files are the same.
 *
 * @return void
 */
    public function testProductionIsComposerJsonPlusTheSite(): void {
        $public = $this->_read('composer.json');
        $production = $this->_read('composer.producao.json');

        $this->assertArrayNotHasKey(SiteArea::PACKAGE, $public['require'], 'The public composer.json never asks for the private site.');
        $this->assertArrayHasKey(SiteArea::PACKAGE, $production['require']);

        $siteRepositories = array_values(array_filter($production['repositories'], fn (array $repository) => $repository['type'] === 'path'));
        $this->assertCount(1, $siteRepositories);
        $this->assertSame('../site', $siteRepositories[0]['url']);
        $this->assertFalse($siteRepositories[0]['options']['symlink'] ?? true, 'The site is copied into vendor/, never linked.');

        unset($production['require'][SiteArea::PACKAGE]);
        $production['repositories'] = array_values(array_filter($production['repositories'], fn (array $repository) => $repository['type'] !== 'path'));
        $this->assertSame($public, $production, 'composer.producao.json must be composer.json plus the site: copy the change there.');
    }

/**
 * The production lock has every package of composer.lock, at the same
 * version, plus the site: the deploy installs from composer.producao.lock,
 * and a package missing there (as nataphp/notify once was) stops it.
 *
 * @return void
 */
    public function testProductionLockIsComposerLockPlusTheSite(): void {
        $public = array_column($this->_read('composer.lock')['packages'], 'version', 'name');
        $production = array_column($this->_read('composer.producao.lock')['packages'], 'version', 'name');

        $this->assertArrayHasKey(SiteArea::PACKAGE, $production);
        unset($production[SiteArea::PACKAGE]);
        ksort($public);
        ksort($production);
        $this->assertSame($public, $production,'Update composer.producao.lock: COMPOSER=composer.producao.json composer update <package> --no-install');
    }

/**
 * A composer file of the platform's root.
 *
 * @param string $file File name.
 * @return array<string, mixed>
 */
    protected function _read(string $file): array {
        $data = json_decode((string)file_get_contents(ROOT . $file), true);
        $this->assertIsArray($data, $file);

        return $data;
    }

}
