<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Theme;

use Nata\Cache\Cache;

/**
 * Tonal scale (50 to 900) of a colour, built on the pattern of the Ágora primary scale.
 *
 * Each step has the relative luminance of the same step of the Ágora primary scale
 * (`--color-primary-50` … `--color-primary-900` of the 4.0.4 package), so it has the
 * same contrast with white and with the dark text: 600 has 7:1 with white (AAA), 900
 * has 16:1, and 50 to 300 have at least 8:1 with neutral-900. The hue is the
 * freguesia's; the chroma follows the Ágora profile (greyish light tones, the most
 * saturated tones in the middle), scaled to the chroma of the given colour and reduced
 * where sRGB cannot show it. Computed in OKLCH.
 *
 * The scale depends only on the colour, so it is cached by colour for every freguesia
 * (the `daily` cache, key `color_scale_<version>_<rrggbb>`).
 */
class ColorScale {

/**
 * Version of the computation, in the cache key: change it when the scale changes.
 *
 * @var int
 */
    public const VERSION = 1;

/**
 * Relative luminance of each step of the Ágora primary scale (WCAG).
 *
 * @var array<int, float>
 */
    public const LUMINANCE = [
        50 => 0.9716,
        100 => 0.9201,
        200 => 0.8503,
        300 => 0.6326,
        400 => 0.3033,
        500 => 0.1643,
        600 => 0.0987,
        700 => 0.0546,
        800 => 0.0334,
        900 => 0.0144,
    ];

/**
 * OKLCH chroma of each step of the Ágora primary scale, relative to the step 500.
 *
 * @var array<int, float>
 */
    public const CHROMA = [
        50 => 0.019,
        100 => 0.055,
        200 => 0.107,
        300 => 0.283,
        400 => 0.708,
        500 => 1.0,
        600 => 0.964,
        700 => 0.764,
        800 => 0.654,
        900 => 0.439,
    ];

/**
 * Steps lighter than the text: their luminance never falls below the target, so the
 * dark text keeps its contrast; the others never rise above it.
 *
 * @var array<int, int>
 */
    private const LIGHT_STEPS = [50, 100, 200, 300, 400];

/**
 * Scales already computed in this request.
 *
 * @var array<string, array<int, string>>
 */
    private static array $_computed = [];

/**
 * The scale of a colour.
 *
 * @param string $color Colour (#rgb or #rrggbb).
 * @return array<int, string> Step (50 … 900) => #rrggbb.
 */
    public static function generate(string $color): array {
        $color = Contrast::normalize($color);
        if (isset(self::$_computed[$color])) {
            return self::$_computed[$color];
        }

        $key = sprintf('color_scale_%d_%s', self::VERSION, substr($color, 1));

        return self::$_computed[$color] = Cache::remember($key, fn (): array => self::compute($color), 'daily');
    }

/**
 * Computes the scale of a colour, without the cache.
 *
 * @param string $color Colour (#rrggbb).
 * @return array<int, string> Step (50 … 900) => #rrggbb.
 */
    public static function compute(string $color): array {
        [, $chroma, $hue] = self::oklch($color);
        $nearest = self::nearestStep($color);
        $baseChroma = min(0.4, $chroma / self::CHROMA[$nearest]);

        $scale = [];
        foreach (self::LUMINANCE as $step => $luminance) {
            $scale[$step] = self::_tone($luminance, $baseChroma * self::CHROMA[$step], $hue, in_array($step, self::LIGHT_STEPS, true));
        }

        return $scale;
    }

/**
 * The colour, lightened or darkened in OKLCH (same hue, same chroma where sRGB can
 * show it) to a relative luminance: at least it, when lighter is true, at most it
 * otherwise.
 *
 * @param string $color Colour (#rrggbb).
 * @param float $luminance Target relative luminance.
 * @param bool $lighter Whether the result must reach the luminance from above.
 * @return string #rrggbb
 */
    public static function withLuminance(string $color, float $luminance, bool $lighter): string {
        [, $chroma, $hue] = self::oklch(Contrast::normalize($color));

        return self::_tone($luminance, $chroma, $hue, $lighter);
    }

/**
 * The step whose luminance is closest to the colour's.
 *
 * @param string $color Colour (#rrggbb).
 * @return int
 */
    public static function nearestStep(string $color): int {
        $logLuminance = log(Contrast::luminance($color) + 0.05);
        $nearest = 500;
        $smallest = INF;
        foreach (self::LUMINANCE as $step => $luminance) {
            $distance = abs(log($luminance + 0.05) - $logLuminance);
            if ($distance < $smallest) {
                $smallest = $distance;
                $nearest = $step;
            }
        }

        return $nearest;
    }

/**
 * OKLCH of a colour: lightness (0–1), chroma and hue (radians).
 *
 * @param string $color Colour (#rrggbb).
 * @return array{0: float, 1: float, 2: float}
 */
    public static function oklch(string $color): array {
        $linear = array_map(fn (int $channel): float => self::_toLinear($channel / 255), Contrast::rgb($color));
        [$lightness, $a, $b] = self::_linearToOklab($linear);

        return [$lightness, hypot($a, $b), atan2($b, $a)];
    }

/**
 * The colour with the target luminance, the hue and at most the chroma given.
 *
 * Searches the OKLCH lightness: for a light step, the darkest colour whose luminance
 * reaches the target; for a dark step, the lightest one that stays below it.
 *
 * @param float $luminance Target relative luminance.
 * @param float $chroma Wanted chroma.
 * @param float $hue Hue (radians).
 * @param bool $light Whether it is a light step.
 * @return string #rrggbb
 */
    private static function _tone(float $luminance, float $chroma, float $hue, bool $light): string {
        $low = 0.0;
        $high = 1.0;
        $best = $light ? '#ffffff' : '#000000';
        for ($iteration = 0; $iteration < 22; $iteration++) {
            $lightness = ($low + $high) / 2;
            $candidate = self::_inGamut($lightness, $chroma, $hue);
            if (Contrast::luminance($candidate) >= $luminance) {
                $high = $lightness;
                if ($light) {
                    $best = $candidate;
                }
            } else {
                $low = $lightness;
                if (!$light) {
                    $best = $candidate;
                }
            }
        }

        return $best;
    }

/**
 * The colour with this lightness and hue and the largest chroma, up to the one given,
 * that sRGB can show.
 *
 * @param float $lightness OKLCH lightness.
 * @param float $chroma Wanted chroma.
 * @param float $hue Hue (radians).
 * @return string #rrggbb
 */
    private static function _inGamut(float $lightness, float $chroma, float $hue): string {
        $linear = self::_oklabToLinear($lightness, $chroma * cos($hue), $chroma * sin($hue));
        if (self::_fits($linear)) {
            return self::_hex($linear);
        }
        $low = 0.0;
        $high = $chroma;
        for ($iteration = 0; $iteration < 14; $iteration++) {
            $middle = ($low + $high) / 2;
            if (self::_fits(self::_oklabToLinear($lightness, $middle * cos($hue), $middle * sin($hue)))) {
                $low = $middle;
            } else {
                $high = $middle;
            }
        }

        return self::_hex(self::_oklabToLinear($lightness, $low * cos($hue), $low * sin($hue)));
    }

/**
 * Whether linear sRGB channels are inside the gamut.
 *
 * @param array<int, float> $linear Linear channels.
 * @return bool
 */
    private static function _fits(array $linear): bool {
        foreach ($linear as $channel) {
            if ($channel < -0.0001 || $channel > 1.0001) {
                return false;
            }
        }

        return true;
    }

/**
 * Hexadecimal of linear sRGB channels.
 *
 * @param array<int, float> $linear Linear channels.
 * @return string #rrggbb
 */
    private static function _hex(array $linear): string {
        $channels = array_map(function (float $value): int {
            $value = max(0.0, min(1.0, $value));
            $encoded = $value <= 0.0031308 ? 12.92 * $value : 1.055 * ($value ** (1 / 2.4)) - 0.055;

            return (int)round($encoded * 255);
        }, $linear);

        return sprintf('#%02x%02x%02x', ...$channels);
    }

/**
 * Linear value of an sRGB channel (0–1).
 *
 * @param float $value Encoded channel.
 * @return float
 */
    private static function _toLinear(float $value): float {
        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }

/**
 * OKLab of linear sRGB channels.
 *
 * @param array<int, float> $linear Linear channels.
 * @return array{0: float, 1: float, 2: float}
 */
    private static function _linearToOklab(array $linear): array {
        [$red, $green, $blue] = $linear;
        $long = (0.4122214708 * $red + 0.5363325363 * $green + 0.0514459929 * $blue) ** (1 / 3);
        $medium = (0.2119034982 * $red + 0.6806995451 * $green + 0.1073969566 * $blue) ** (1 / 3);
        $short = (0.0883024619 * $red + 0.2817188376 * $green + 0.6299787005 * $blue) ** (1 / 3);

        return [
            0.2104542553 * $long + 0.7936177850 * $medium - 0.0040720468 * $short,
            1.9779984951 * $long - 2.4285922050 * $medium + 0.4505937099 * $short,
            0.0259040371 * $long + 0.7827717662 * $medium - 0.8086757660 * $short,
        ];
    }

/**
 * Linear sRGB channels of an OKLab colour (may be outside the gamut).
 *
 * @param float $lightness L.
 * @param float $a a.
 * @param float $b b.
 * @return array<int, float>
 */
    private static function _oklabToLinear(float $lightness, float $a, float $b): array {
        $long = ($lightness + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $medium = ($lightness - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $short = ($lightness - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        return [
            4.0767416621 * $long - 3.3077115913 * $medium + 0.2309699292 * $short,
            -1.2684380046 * $long + 2.6097574011 * $medium - 0.3413193965 * $short,
            -0.0041960863 * $long - 0.7034134180 * $medium + 1.7076043090 * $short,
        ];
    }

}
