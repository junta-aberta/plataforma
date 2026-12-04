<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Site;

use App\Core\Site\SiteArea;
use Nata\Core\Plugin;
use Nata\View\View;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Sentinel of CONTORNO-NATAPHP-10: the view looks for a template in the app's
 * folders before the plugin's, so a plugin's layout.tpl loses to the app's
 * (the site plugin uses site_layout.tpl). Fails when NataPHP takes the nearest
 * layout (the plugin's own): then rename the site's layout back to layout.tpl
 * and delete this test.
 */
class SiteLayoutSentinelTest extends TestCase {

/**
 * The first layout.tpl found for a view of the site plugin is still the app's.
 *
 * @return void
 */
    public function testPluginLayoutIsStillShadowedByTheApp(): void {
        $view = new View();
        $view->plugin(SiteArea::PLUGIN);
        $view->channel('http');
        $view->folder('Pages');
        $paths = (new ReflectionMethod(View::class, '_paths'))->invoke($view, 'layout');

        $pluginLayout = realpath(Plugin::path(SiteArea::PLUGIN) . 'templates' . DS . 'http' . DS . 'layout.tpl');
        $this->assertContains(dirname((string)$pluginLayout), array_map('realpath', $paths), 'The plugin\x27s folder is searched too.');

        $found = null;
        foreach ($paths as $path) {
            if (is_file($path . DS . 'layout.tpl')) {
                $found = realpath($path . DS . 'layout.tpl');
                break;
            }
        }
        $this->assertNotNull($found);
        $this->assertSame(realpath(ROOT . 'templates' . DS . 'http' . DS . 'layout.tpl'), $found, 'NataPHP now takes the plugin\'s layout.tpl (NATAPHP-10 fixed): remove CONTORNO-NATAPHP-10.');
    }

}
