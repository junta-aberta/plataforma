<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Theme;

use App\Core\Theme\Contrast;
use App\Core\Theme\TenantColors;
use PHPUnit\Framework\TestCase;

/**
 * Tenant colours with guaranteed AA contrast.
 */
class TenantColorsTest extends TestCase {

/**
 * Known contrast ratios.
 *
 * @return void
 */
    public function testContrastRatio(): void {
        $this->assertEqualsWithDelta(21.0, Contrast::ratio('#000000', '#ffffff'), 0.01);
        $this->assertEqualsWithDelta(1.0, Contrast::ratio('#777777', '#777777'), 0.01);
        $this->assertEqualsWithDelta(4.48, Contrast::ratio('#777777', '#ffffff'), 0.01);
    }

/**
 * Dark colour: white text on it, used without adjustments, without warnings.
 *
 * @return void
 */
    public function testDarkColorWithoutAdjustments(): void {
        $colors = TenantColors::calculate('#1d5c4a', '#123456');

        $this->assertSame('#1d5c4a', $colors['variables']['--tenant-primary']);
        $this->assertSame('#ffffff', $colors['variables']['--tenant-primary-contrast']);
        $this->assertSame('#1d5c4a', $colors['variables']['--tenant-primary-text']);
        $this->assertSame('#000000', $colors['variables']['--tenant-primary-shade']);
        $this->assertSame([], $colors['warnings']);
    }

/**
 * Light colour: neutral-900 text on it; as text and outline on white it is darkened,
 * with a warning.
 *
 * @return void
 */
    public function testLightColorUsesDarkTextAndIsDarkenedAsText(): void {
        $colors = TenantColors::calculate('#f5c400', '#123456');
        $variables = $colors['variables'];

        $this->assertSame('#f5c400', $variables['--tenant-primary']);
        $this->assertSame(TenantColors::NEUTRAL_900, $variables['--tenant-primary-contrast']);
        $this->assertSame('#ffffff', $variables['--tenant-primary-shade']);
        $this->assertGreaterThanOrEqual(4.5, Contrast::ratio($variables['--tenant-primary-contrast'], $variables['--tenant-primary']));
        $this->assertGreaterThanOrEqual(4.5, Contrast::ratio($variables['--tenant-primary-text'], '#ffffff'));
        $this->assertGreaterThanOrEqual(3.0, Contrast::ratio($variables['--tenant-primary-ui'], '#ffffff'));
        $this->assertNotSame('#f5c400', $variables['--tenant-primary-text']);
        $this->assertCount(2, $colors['warnings']);
    }

/**
 * Mid tone where no text reaches 4.5:1: the background is darkened, with a warning.
 *
 * @return void
 */
    public function testMidToneDarkensTheBackground(): void {
        $colors = TenantColors::calculate('#123456', '#b4632a');
        $variables = $colors['variables'];

        $this->assertNotSame('#b4632a', $variables['--tenant-secondary']);
        $this->assertSame('#ffffff', $variables['--tenant-secondary-contrast']);
        $this->assertGreaterThanOrEqual(4.5, Contrast::ratio('#ffffff', $variables['--tenant-secondary']));
        $this->assertStringContainsString('Nenhum texto', $colors['warnings'][0]);
    }

/**
 * Invalid colour: the default colour is used, with a warning; the CSS never carries the given value.
 *
 * @return void
 */
    public function testInvalidColorDoesNotReachTheCss(): void {
        $colors = TenantColors::calculate('red;}body{display:none', '#123456');

        $this->assertSame(TenantColors::DEFAULT_COLOR, $colors['variables']['--tenant-primary']);
        $this->assertStringNotContainsString('display', TenantColors::css($colors['variables']));
        $this->assertStringContainsString('não é válida', $colors['warnings'][0]);
    }

/**
 * Every combination of a sample of colours meets the AA minimums.
 *
 * @return void
 */
    public function testSampleAlwaysMeetsTheMinimums(): void {
        foreach (['#000000', '#ffffff', '#ff0000', '#00ff00', '#0000ff', '#808080', '#b4632a', '#f5c400', '#1d5c4a', '#7a2048', '#55aaff'] as $color) {
            $variables = TenantColors::calculate($color, $color)['variables'];
            $this->assertGreaterThanOrEqual(4.5, Contrast::ratio($variables['--tenant-primary-contrast'], $variables['--tenant-primary']), $color);
            $this->assertGreaterThanOrEqual(4.5, Contrast::ratio($variables['--tenant-primary-text'], '#ffffff'), $color);
            $this->assertGreaterThanOrEqual(3.0, Contrast::ratio($variables['--tenant-primary-ui'], '#ffffff'), $color);
        }
    }

}
