<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Theme;

/**
 * CSS variables of a freguesia's colours, with AAA contrast for text, as the Ágora
 * asks («preferencialmente AAA e em raras e específicas excepções AA»).
 *
 * For each colour (primary, secondary):
 *  --tenant-<colour>-50 … -900: the tonal scale of the colour (ColorScale), with
 *    the contrasts of the Ágora primary scale (600 has 7:1 with white);
 *  --tenant-<colour>: background of buttons and bands; the colour itself when a
 *    text (white or neutral-900) reaches 7:1 on it, otherwise the colour lightened
 *    (with neutral-900) or darkened (with white) just enough, whichever changes it
 *    less, with the same hue and chroma;
 *  --tenant-<colour>-contrast: text on the colour, white or neutral-900 (≥ 7:1);
 *  --tenant-<colour>-text: the colour as text or link on white (≥ 7:1: the colour,
 *    or the step 600 of its scale);
 *  --tenant-<colour>-ui: outlines, icons and indicators on white (≥ 3:1);
 *  --tenant-<colour>-shade: black or white, for the hover/active tones (color-mix
 *    in the CSS): moves the colour away from the text, never lowers the contrast.
 *
 * Each adjustment produces a warning for the back office (in pt-PT, shown to
 * whoever manages the freguesia).
 */
class TenantColors {

/**
 * White.
 *
 * @var string
 */
    public const WHITE = '#ffffff';

/**
 * Ágora neutral-900 (dark text).
 *
 * @var string
 */
    public const NEUTRAL_900 = '#2b363c';

/**
 * Colour used when the freguesia's is invalid.
 *
 * @var string
 */
    public const DEFAULT_COLOR = '#2b363c';

/**
 * Minimum contrast for text (AAA, normal text).
 *
 * @var float
 */
    public const TEXT_MINIMUM = 7.0;

/**
 * Minimum contrast for graphical components (AA, 1.4.11).
 *
 * @var float
 */
    public const UI_MINIMUM = 3.0;

/**
 * Computes the variables and the warnings of the freguesia's two colours.
 *
 * @param string|null $primaryColor Primary colour (#rrggbb).
 * @param string|null $secondaryColor Secondary colour (#rrggbb).
 * @return array{variables: array<string, string>, warnings: array<int, string>}
 */
    public static function calculate(?string $primaryColor, ?string $secondaryColor): array {
        $variables = [];
        $warnings = [];
        foreach (['primary' => [$primaryColor, 'primária'], 'secondary' => [$secondaryColor, 'secundária']] as $name => [$color, $label]) {
            [$colorVariables, $colorWarnings] = self::_calculateColor((string)$color, $label);
            foreach ($colorVariables as $suffix => $value) {
                $variables['--tenant-' . $name . $suffix] = $value;
            }
            array_push($warnings, ...$colorWarnings);
        }

        return ['variables' => $variables, 'warnings' => $warnings];
    }

/**
 * The two scales, to show them in the back office.
 *
 * @param array<string, string> $variables Variables from calculate().
 * @return array<string, array<int, string>> Label (Cor principal, Cor secundária) => step => #rrggbb.
 */
    public static function scales(array $variables): array {
        $scales = [];
        foreach (['primary' => 'Cor principal', 'secondary' => 'Cor secundária'] as $name => $label) {
            foreach (array_keys(ColorScale::LUMINANCE) as $step) {
                $scales[$label][$step] = $variables['--tenant-' . $name . '-' . $step];
            }
        }

        return $scales;
    }

/**
 * :root CSS block with the variables (the values are always validated #rrggbb).
 *
 * @param array<string, string> $variables Variables from calculate().
 * @return string
 */
    public static function css(array $variables): string {
        $declarations = [];
        foreach ($variables as $name => $value) {
            $declarations[] = $name . ':' . $value;
        }

        return ':root{' . implode(';', $declarations) . '}';
    }

/**
 * Variables and warnings of one colour.
 *
 * @param string $color Given colour.
 * @param string $label Name of the colour in the warnings (primária, secundária).
 * @return array{0: array<string, string>, 1: array<int, string>}
 */
    private static function _calculateColor(string $color, string $label): array {
        $warnings = [];
        if (!Contrast::isValid($color)) {
            $warnings[] = sprintf('A cor %s "%s" não é válida: foi usada %s.', $label, $color, self::DEFAULT_COLOR);
            $color = self::DEFAULT_COLOR;
        }
        $color = Contrast::normalize($color);
        $scale = ColorScale::generate($color);

        // Text on the colour: white or neutral-900, whichever has more contrast.
        $background = $color;
        $whiteContrast = Contrast::ratio(self::WHITE, $background);
        $darkContrast = Contrast::ratio(self::NEUTRAL_900, $background);
        $textOnColor = $whiteContrast >= $darkContrast ? self::WHITE : self::NEUTRAL_900;
        if (max($whiteContrast, $darkContrast) < self::TEXT_MINIMUM) {
            [$background, $textOnColor] = self::_closestBackground($color);
            $warnings[] = sprintf(
                'Nenhum texto (branco ou escuro) chega ao contraste AAA (7:1) sobre a cor %s %s: nos fundos com texto é usado o tom %s, da mesma cor.',
                $label,
                $color,
                $background
            );
        }

        // The colour as text or link on white.
        $asText = Contrast::ratio($color, self::WHITE) >= self::TEXT_MINIMUM ? $color : $scale[600];
        if ($asText !== $color) {
            $warnings[] = sprintf('A cor %s %s não chega ao contraste AAA (7:1) como texto sobre branco: nos textos e ligações é usado o tom %s, da mesma cor.', $label, $color, $asText);
        }

        // Outlines, icons and indicators on white.
        $asUi = Contrast::darkenUntil($color, self::WHITE, self::UI_MINIMUM);
        if ($asUi !== $color) {
            $warnings[] = sprintf('A cor %s %s tem pouco contraste em contornos e ícones sobre branco: é usada %s.', $label, $color, $asUi);
        }

        $variables = [];
        foreach ($scale as $step => $tone) {
            $variables['-' . $step] = $tone;
        }
        $variables += [
            '' => $background,
            '-contrast' => $textOnColor,
            '-text' => $asText,
            '-ui' => $asUi,
            '-shade' => $textOnColor === self::WHITE ? '#000000' : self::WHITE,
        ];

        return [$variables, $warnings];
    }

/**
 * The colour, lightened or darkened as little as possible, with a text that has 7:1
 * on it: lighter with neutral-900, or darker with white, whichever is closer.
 *
 * @param string $color The freguesia's colour (#rrggbb).
 * @return array{0: string, 1: string} Background and text.
 */
    private static function _closestBackground(string $color): array {
        // Luminances where each text reaches the minimum (WCAG ratio formula).
        $lightest = (Contrast::luminance(self::WHITE) + 0.05) / self::TEXT_MINIMUM - 0.05;
        $darkest = (Contrast::luminance(self::NEUTRAL_900) + 0.05) * self::TEXT_MINIMUM - 0.05;
        $darker = ColorScale::withLuminance($color, $lightest, false);
        $lighter = ColorScale::withLuminance($color, $darkest, true);

        $logLuminance = log(Contrast::luminance($color) + 0.05);
        $darkerDistance = abs(log(Contrast::luminance($darker) + 0.05) - $logLuminance);
        $lighterDistance = abs(log(Contrast::luminance($lighter) + 0.05) - $logLuminance);
        if ($lighterDistance < $darkerDistance && Contrast::ratio(self::NEUTRAL_900, $lighter) >= self::TEXT_MINIMUM) {
            return [$lighter, self::NEUTRAL_900];
        }

        return [$darker, self::WHITE];
    }

}
