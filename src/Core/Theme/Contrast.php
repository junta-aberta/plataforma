<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Theme;

use InvalidArgumentException;

/**
 * Colour contrast according to WCAG 2.x (sRGB relative luminance).
 */
class Contrast {

/**
 * Normalizes a hexadecimal colour (#rgb or #rrggbb) to lowercase #rrggbb.
 *
 * @param string $color Colour.
 * @return string
 * @throws \InvalidArgumentException Invalid colour.
 */
    public static function normalize(string $color): string {
        $color = strtolower(trim($color));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $color, $parts)) {
            return '#' . $parts[1] . $parts[1] . $parts[2] . $parts[2] . $parts[3] . $parts[3];
        }
        if (!preg_match('/^#[0-9a-f]{6}$/', $color)) {
            throw new InvalidArgumentException(sprintf('Invalid colour: %s', $color));
        }

        return $color;
    }

/**
 * Whether the colour is a valid hexadecimal.
 *
 * @param string $color Colour.
 * @return bool
 */
    public static function isValid(string $color): bool {
        return (bool)preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', trim($color));
    }

/**
 * Relative luminance (0 = black, 1 = white).
 *
 * @param string $color Hexadecimal colour.
 * @return float
 */
    public static function luminance(string $color): float {
        [$red, $green, $blue] = self::rgb($color);
        $linear = function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $linear($red) + 0.7152 * $linear($green) + 0.0722 * $linear($blue);
    }

/**
 * Contrast ratio between two colours (1 to 21).
 *
 * @param string $firstColor Hexadecimal colour.
 * @param string $secondColor Hexadecimal colour.
 * @return float
 */
    public static function ratio(string $firstColor, string $secondColor): float {
        $firstLuminance = self::luminance($firstColor);
        $secondLuminance = self::luminance($secondColor);

        return (max($firstLuminance, $secondLuminance) + 0.05) / (min($firstLuminance, $secondLuminance) + 0.05);
    }

/**
 * Darkens the colour (mixing it with black) until it has at least $minimum
 * contrast with $background. Returns the colour itself if it already complies.
 *
 * @param string $color Colour to adjust.
 * @param string $background Background colour.
 * @param float $minimum Minimum contrast.
 * @return string Adjusted colour (#rrggbb).
 */
    public static function darkenUntil(string $color, string $background, float $minimum): string {
        $color = self::normalize($color);
        [$red, $green, $blue] = self::rgb($color);
        for ($percentage = 100; $percentage >= 0; $percentage--) {
            $factor = $percentage / 100;
            $candidate = sprintf('#%02x%02x%02x', (int)round($red * $factor), (int)round($green * $factor), (int)round($blue * $factor));
            if (self::ratio($candidate, $background) >= $minimum) {
                return $candidate;
            }
        }

        return '#000000';
    }

/**
 * RGB components (0-255).
 *
 * @param string $color Hexadecimal colour.
 * @return array{0: int, 1: int, 2: int}
 */
    public static function rgb(string $color): array {
        $color = self::normalize($color);

        return [hexdec(substr($color, 1, 2)), hexdec(substr($color, 3, 2)), hexdec(substr($color, 5, 2))];
    }

}
