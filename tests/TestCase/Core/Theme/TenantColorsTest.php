<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Theme;

use App\Core\Theme\ColorScale;
use App\Core\Theme\Contrast;
use App\Core\Theme\TenantColors;
use PHPUnit\Framework\TestCase;

/**
 * Tenant colours with AAA contrast for text and the scale of each colour.
 */
class TenantColorsTest extends TestCase {

/**
 * Colours of the sample: primaries, greys, light, mid and dark tones.
 *
 * @var array<int, string>
 */
    private const SAMPLE = ['#000000', '#ffffff', '#ff0000', '#00ff00', '#0000ff', '#808080', '#b4632a', '#f5c400', '#1d5c4a', '#7a2048', '#55aaff', '#1a8273', '#e0c030', '#0c302d'];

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
 * Dark colour with 7:1 for white text: used as it is, without warnings.
 *
 * @return void
 */
    public function testDarkColorWithoutAdjustments(): void {
        $colors = TenantColors::calculate('#1f4e8c', '#0c302d');

        $this->assertSame('#1f4e8c', $colors['variables']['--tenant-primary']);
        $this->assertSame('#ffffff', $colors['variables']['--tenant-primary-contrast']);
        $this->assertSame('#1f4e8c', $colors['variables']['--tenant-primary-text']);
        $this->assertSame('#000000', $colors['variables']['--tenant-primary-shade']);
        $this->assertSame([], $colors['warnings']);
    }

/**
 * Light colour: neutral-900 text on it (7:1); as text on white it becomes the step
 * 600 of its scale, with a warning.
 *
 * @return void
 */
    public function testLightColorUsesDarkTextAndTheScaleAsText(): void {
        $colors = TenantColors::calculate('#f5c400', '#0c302d');
        $variables = $colors['variables'];

        $this->assertSame('#f5c400', $variables['--tenant-primary']);
        $this->assertSame(TenantColors::NEUTRAL_900, $variables['--tenant-primary-contrast']);
        $this->assertSame('#ffffff', $variables['--tenant-primary-shade']);
        $this->assertSame($variables['--tenant-primary-600'], $variables['--tenant-primary-text']);
        $this->assertGreaterThanOrEqual(7.0, Contrast::ratio($variables['--tenant-primary-text'], '#ffffff'));
        $this->assertStringContainsString('como texto sobre branco', $colors['warnings'][0]);
    }

/**
 * Mid tone where no text reaches 7:1: the background is the same colour, darkened
 * just enough for white text, with a warning.
 *
 * @return void
 */
    public function testMidToneIsDarkenedJustEnough(): void {
        $colors = TenantColors::calculate('#0c302d', '#b4632a');
        $variables = $colors['variables'];
        $background = $variables['--tenant-secondary'];

        $this->assertNotSame('#b4632a', $background);
        $this->assertSame('#ffffff', $variables['--tenant-secondary-contrast']);
        $this->assertGreaterThanOrEqual(7.0, Contrast::ratio('#ffffff', $background));
        $this->assertLessThan(7.3, Contrast::ratio('#ffffff', $background), 'Darkened only as much as needed.');
        $this->assertEqualsWithDelta(ColorScale::oklch('#b4632a')[2], ColorScale::oklch($background)[2], 0.1, 'Same hue.');
        $this->assertStringContainsString('Nenhum texto', $colors['warnings'][0]);
    }

/**
 * Light mid tone, closer to the light side: lightened for the dark text.
 *
 * @return void
 */
    public function testLightMidToneIsLightened(): void {
        $variables = TenantColors::calculate('#55aaff', '#0c302d')['variables'];

        $this->assertSame(TenantColors::NEUTRAL_900, $variables['--tenant-primary-contrast']);
        $this->assertGreaterThan(Contrast::luminance('#55aaff'), Contrast::luminance($variables['--tenant-primary']));
        $this->assertGreaterThanOrEqual(7.0, Contrast::ratio(TenantColors::NEUTRAL_900, $variables['--tenant-primary']));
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
 * Every colour of a sample: text with 7:1 on the colour and as text on white, and
 * outlines with 3:1.
 *
 * @return void
 */
    public function testSampleAlwaysMeetsTheMinimums(): void {
        foreach (self::SAMPLE as $color) {
            $variables = TenantColors::calculate($color, $color)['variables'];
            $this->assertGreaterThanOrEqual(7.0, Contrast::ratio($variables['--tenant-primary-contrast'], $variables['--tenant-primary']), $color);
            $this->assertGreaterThanOrEqual(7.0, Contrast::ratio($variables['--tenant-primary-text'], '#ffffff'), $color);
            $this->assertGreaterThanOrEqual(3.0, Contrast::ratio($variables['--tenant-primary-ui'], '#ffffff'), $color);
        }
    }

/**
 * Every scale of the sample has the contrasts of the Ágora scale: each step no
 * lighter (dark steps) or no darker (light steps) than the Ágora's, and in order.
 *
 * @return void
 */
    public function testScalesHaveTheContrastsOfTheAgora(): void {
        foreach (self::SAMPLE as $color) {
            $scale = ColorScale::compute($color);
            $this->assertSame(array_keys(ColorScale::LUMINANCE), array_keys($scale), $color);
            $this->assertGreaterThanOrEqual(7.0, Contrast::ratio($scale[600], '#ffffff'), $color);
            $this->assertGreaterThanOrEqual(16.0, Contrast::ratio($scale[900], '#ffffff'), $color);
            foreach ([50, 100, 200, 300] as $step) {
                $this->assertGreaterThanOrEqual(8.0, Contrast::ratio($scale[$step], TenantColors::NEUTRAL_900), $color . ' ' . $step);
            }
            $previous = 1.1;
            foreach ($scale as $step => $tone) {
                $luminance = Contrast::luminance($tone);
                $this->assertLessThan($previous, $luminance, $color . ' ' . $step);
                $this->assertEqualsWithDelta(ColorScale::LUMINANCE[$step], $luminance, ColorScale::LUMINANCE[$step] * 0.06 + 0.002, $color . ' ' . $step);
                $previous = $luminance;
            }
        }
    }

/**
 * From the Ágora's own primary-500, the scale is (almost) the Ágora primary scale.
 *
 * @return void
 */
    public function testAgoraBlueGivesTheAgoraScale(): void {
        $agora = [50 => '#fafcff', 100 => '#f2f6ff', 200 => '#e5eeff', 300 => '#bbd1fd', 400 => '#5f93fc', 500 => '#1a65fa', 600 => '#034ad8', 700 => '#0338a2', 800 => '#002b82', 900 => '#021c51'];

        foreach (ColorScale::compute('#1a65fa') as $step => $tone) {
            foreach ([0, 1, 2] as $channel) {
                $this->assertEqualsWithDelta(Contrast::rgb($agora[$step])[$channel], Contrast::rgb($tone)[$channel], 8, $step . ': ' . $tone);
            }
        }
    }

/**
 * The variables carry both scales, and scales() gives them to the back office.
 *
 * @return void
 */
    public function testVariablesCarryBothScales(): void {
        $variables = TenantColors::calculate('#1f4e8c', '#a14d1d')['variables'];

        $this->assertSame(ColorScale::compute('#1f4e8c')[900], $variables['--tenant-primary-900']);
        $this->assertSame(ColorScale::compute('#a14d1d')[50], $variables['--tenant-secondary-50']);
        $scales = TenantColors::scales($variables);
        $this->assertSame(['Cor principal', 'Cor secundária'], array_keys($scales));
        $this->assertSame($variables['--tenant-secondary-600'], $scales['Cor secundária'][600]);
    }

}
