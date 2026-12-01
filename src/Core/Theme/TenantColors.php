<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Theme;

/**
 * CSS variables of a freguesia's colours, with guaranteed AA contrast.
 *
 * For each colour (primary, secondary):
 *  --tenant-<colour>: background of buttons and bands; darkened if no text
 *    (white or neutral-900) reaches 4.5:1 on it;
 *  --tenant-<colour>-contrast: text on the colour, white or neutral-900 (≥ 4.5:1);
 *  --tenant-<colour>-text: the colour as text or link on white (≥ 4.5:1);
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
 * Minimum contrast for text (AA, normal text).
 *
 * @var float
 */
    public const TEXT_MINIMUM = 4.5;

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

        // Text on the colour: white or neutral-900, whichever has more contrast.
        $background = $color;
        $whiteContrast = Contrast::ratio(self::WHITE, $background);
        $darkContrast = Contrast::ratio(self::NEUTRAL_900, $background);
        $textOnColor = $whiteContrast >= $darkContrast ? self::WHITE : self::NEUTRAL_900;
        if (max($whiteContrast, $darkContrast) < self::TEXT_MINIMUM) {
            $background = Contrast::darkenUntil($color, self::WHITE, self::TEXT_MINIMUM);
            $textOnColor = self::WHITE;
            $warnings[] = sprintf(
                'Nenhum texto (branco ou escuro) tem contraste suficiente sobre a cor %s %s: nos fundos com texto é usada %s.',
                $label,
                $color,
                $background
            );
        }

        // The colour as text or link on white.
        $asText = Contrast::darkenUntil($color, self::WHITE, self::TEXT_MINIMUM);
        if ($asText !== $color) {
            $warnings[] = sprintf('A cor %s %s tem pouco contraste como texto sobre branco: nos textos e links é usada %s.', $label, $color, $asText);
        }

        // Outlines, icons and indicators on white.
        $asUi = Contrast::darkenUntil($color, self::WHITE, self::UI_MINIMUM);
        if ($asUi !== $color) {
            $warnings[] = sprintf('A cor %s %s tem pouco contraste em contornos e ícones sobre branco: é usada %s.', $label, $color, $asUi);
        }

        $variables = [
            '' => $background,
            '-contrast' => $textOnColor,
            '-text' => $asText,
            '-ui' => $asUi,
            '-shade' => $textOnColor === self::WHITE ? '#000000' : self::WHITE,
        ];

        return [$variables, $warnings];
    }

}
