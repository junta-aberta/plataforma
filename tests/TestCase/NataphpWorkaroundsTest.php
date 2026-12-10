<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use PHPUnit\Framework\TestCase;

/**
 * Sentinels of the workarounds of NataPHP bugs (CONTORNO-NATAPHP-<n>): each
 * one fails when the core is fixed, so that the workaround is removed.
 */
class NataphpWorkaroundsTest extends TestCase {

/**
 * NATAPHP-27: the fetch of nata.js joins its X-CSRF-Token with
 * Object.assign, which drops headers given as a Headers object (the Range of
 * the map tiles). Workaround: RangeSource in public/js/street-map.js.
 *
 * @return void
 */
    public function testNataFetchStillDropsHeadersObjects(): void {
        $nata = (string)file_get_contents(ROOT . 'vendor' . DS . 'nataphp' . DS . 'core' . DS . 'frontend' . DS . 'src' . DS . 'js' . DS . 'nata.js');
        $this->assertStringContainsString(
            "args[1].headers = Object.assign({ 'X-CSRF-Token': csrfToken }, args[1].headers);",
            $nata,
            'NATAPHP-27 looks fixed: remove CONTORNO-NATAPHP-27 (RangeSource in public/js/street-map.js) and this test.'
        );
        $this->assertStringContainsString('CONTORNO-NATAPHP-27', (string)file_get_contents(ROOT . 'public' . DS . 'js' . DS . 'street-map.js'));
    }

}
