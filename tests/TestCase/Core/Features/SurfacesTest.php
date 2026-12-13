<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Features;

use App\Core\Features\Surfaces;
use App\Core\Home\HomeLinks;
use Nata\Core\Configure;
use PHPUnit\Framework\TestCase;

/**
 * Where each module may appear (config/surfaces.php): every feature has its
 * line, with known surfaces only; the bootstraps of the modules register
 * nowhere else; a registration on a surface its feature does not list is
 * dropped.
 */
class SurfacesTest extends TestCase {

/**
 * Name of the registrations this test makes, to tell them from the real ones.
 *
 * @var string
 */
    private const TEST_NAME = 'surfaces-test';

/**
 * Every feature of config/features.php has its line, and nothing else has.
 *
 * @return void
 */
    public function testEveryFeatureDecidesWhereItAppears(): void {
        $features = array_keys((array)Configure::read('Features.available'));
        $surfaces = (array)Configure::read('Features.surfaces');
        $this->assertSame([], array_values(array_diff($features, array_keys($surfaces))), 'Features without a line in config/surfaces.php.');
        $this->assertSame([], array_values(array_diff(array_keys($surfaces), $features)), 'Lines of config/surfaces.php for unknown features.');
        foreach ($surfaces as $feature => $list) {
            $this->assertIsArray($list, $feature);
            $this->assertSame([], array_values(array_diff($list, array_keys(Surfaces::LABELS))), 'Unknown surface for ' . $feature . '.');
            $this->assertSame(count($list), count(array_unique($list)), 'Repeated surface for ' . $feature . '.');
        }
    }

/**
 * The bootstraps (loaded by tests/bootstrap.php) register only where
 * config/surfaces.php lets them.
 *
 * @return void
 */
    public function testModulesRegisterOnlyWhereAllowed(): void {
        $refused = array_values(array_filter(Surfaces::refused(), fn (string $entry): bool => !str_ends_with($entry, ' ' . self::TEST_NAME)));
        $this->assertSame([], $refused, 'Registrations on a surface their feature does not list in config/surfaces.php.');
    }

/**
 * A registration on a surface its feature does not list is dropped; the
 * modules only for the management area appear nowhere.
 *
 * @return void
 */
    public function testRefusesOtherSurfaces(): void {
        $this->assertTrue(Surfaces::allows('pharmacies', Surfaces::NOW));
        $this->assertFalse(Surfaces::allows('dog_licences', Surfaces::HOME));
        $this->assertFalse(Surfaces::allows('unknown', Surfaces::MENU));
        $this->assertSame([], array_filter(Surfaces::LABELS, fn (string $label, string $surface): bool => Surfaces::allows('acao_social', $surface), ARRAY_FILTER_USE_BOTH));
        $this->assertContains('pharmacies', Surfaces::features(Surfaces::NOW));

        HomeLinks::register(self::TEST_NAME, 'dog_licences', 1, fn (): array => ['label' => 'x', 'description' => 'x', 'url' => '/x']);
        $this->assertContains('dog_licences home_links ' . self::TEST_NAME, Surfaces::refused());
    }

}
