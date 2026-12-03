<?php
/**
 * Junta Aberta: illustrations of the sample seeds.
 *
 * Draws, with PHP's GD, the placeholder images of the demonstration (Vale
 * Exemplo) until real photographs (own or with a free licence) replace them:
 * simple geometric drawings, without people nor real places. Their origin and
 * licence are in ORIGEM.md, next to this file.
 *
 *     php seeds/assets/gerar-ilustracoes.php
 *
 * @license EUPL-1.2 (the script); the images it draws: CC0 1.0.
 */

$directory = __DIR__ . DIRECTORY_SEPARATOR;

/**
 * Allocates a colour from "#rrggbb".
 *
 * @param \GdImage $image Image.
 * @param string $hex Colour.
 * @return int
 */
function colour(GdImage $image, string $hex): int {
    return imagecolorallocate($image, hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)));
}

/**
 * A new image filled with a colour.
 *
 * @param int $width Width.
 * @param int $height Height.
 * @param string $background Colour.
 * @return \GdImage
 */
function canvas(int $width, int $height, string $background): GdImage {
    $image = imagecreatetruecolor($width, $height);
    imageantialias($image, true);
    imagefilledrectangle($image, 0, 0, $width, $height, colour($image, $background));

    return $image;
}

// Works on a street: new pavement, lamps and a cone (3:2, for the large highlight).
$image = canvas(1500, 1000, '#dde8ee');
foreach ([[80, 380, 420], [520, 300, 380], [960, 340, 460]] as [$x, $top, $w]) {
    imagefilledrectangle($image, $x, $top, $x + $w, 640, colour($image, '#e9d8c4'));
    imagefilledpolygon($image, [$x - 20, $top, (int)($x + $w / 2), $top - 90, $x + $w + 20, $top], colour($image, '#b4632a'));
}
imagefilledrectangle($image, 0, 640, 1500, 720, colour($image, '#c9c2b4'));
imagefilledrectangle($image, 0, 720, 1500, 1000, colour($image, '#4a5258'));
for ($x = 40; $x < 1500; $x += 220) {
    imagefilledrectangle($image, $x, 855, $x + 120, 870, colour($image, '#f2f2f2'));
}
foreach ([260, 760, 1260] as $x) {
    imagefilledrectangle($image, $x, 420, $x + 10, 650, colour($image, '#2b3338'));
    imagefilledellipse($image, $x + 5, 412, 46, 30, colour($image, '#f6d36b'));
}
imagefilledpolygon($image, [1080, 720, 1120, 600, 1160, 720], colour($image, '#e86a1f'));
imagepng($image, $directory . 'obras-rua.png', 9);

// Christmas fair: stalls with striped awnings and a line of lights (16:9).
$image = canvas(1200, 675, '#1d2f4a');
$lights = ['#f6d36b', '#f2a65a', '#e8e3d3'];
for ($x = 0; $x <= 1200; $x += 40) {
    $y = 120 + (int)(30 * sin($x / 120));
    imagefilledellipse($image, $x, $y, 16, 16, colour($image, $lights[($x / 40) % 3]));
}
foreach ([60, 440, 820] as $x) {
    imagefilledrectangle($image, $x, 330, $x + 320, 560, colour($image, '#8a5a3c'));
    for ($stripe = 0; $stripe < 8; $stripe++) {
        imagefilledrectangle($image, $x + $stripe * 40, 280, $x + $stripe * 40 + 40, 330, colour($image, $stripe % 2 ? '#f4f1ea' : '#b8362e'));
    }
    imagefilledrectangle($image, $x + 20, 380, $x + 300, 400, colour($image, '#d9b98f'));
}
imagefilledrectangle($image, 0, 560, 1200, 675, colour($image, '#2c3e57'));
imagepng($image, $directory . 'feira-natal.png', 9);

// Garden of a square: round trees on grass (16:9).
$image = canvas(1200, 675, '#e6eee9');
imagefilledrectangle($image, 0, 470, 1200, 675, colour($image, '#7fa68c'));
foreach ([[180, 330, 150, '#1f5e4c'], [430, 360, 120, '#5f8b7c'], [700, 320, 160, '#1f5e4c'], [980, 350, 130, '#5f8b7c']] as [$x, $y, $r, $hex]) {
    imagefilledrectangle($image, $x - 12, $y, $x + 12, 500, colour($image, '#6b4a2e'));
    imagefilledellipse($image, $x, $y, $r * 2, $r * 2, colour($image, $hex));
}
imagepng($image, $directory . 'jardim.png', 9);

// Playground: a slide, a swing and soft flooring (16:9).
$image = canvas(1200, 675, '#e4eef6');
imagefilledrectangle($image, 0, 500, 1200, 675, colour($image, '#3f8f6b'));
imagefilledrectangle($image, 140, 470, 1060, 540, colour($image, '#c95b3c'));
imagefilledrectangle($image, 220, 260, 240, 500, colour($image, '#2f4a66'));
imagefilledrectangle($image, 360, 260, 380, 500, colour($image, '#2f4a66'));
imagefilledrectangle($image, 220, 250, 380, 270, colour($image, '#2f4a66'));
imagefilledpolygon($image, [380, 270, 600, 480, 560, 500, 360, 300], colour($image, '#f2b33d'));
imagesetthickness($image, 6);
imageline($image, 700, 220, 680, 420, colour($image, '#2f4a66'));
imageline($image, 900, 220, 920, 420, colour($image, '#2f4a66'));
imageline($image, 680, 220, 920, 220, colour($image, '#2f4a66'));
imageline($image, 770, 220, 770, 380, colour($image, '#6b7f92'));
imageline($image, 830, 220, 830, 380, colour($image, '#6b7f92'));
imagefilledrectangle($image, 755, 380, 845, 395, colour($image, '#c95b3c'));
imagepng($image, $directory . 'parque-infantil.png', 9);

// Forest path cleared of brush: hills, pines and a dirt track (16:9).
$image = canvas(1200, 675, '#eaf0ea');
imagefilledpolygon($image, [0, 420, 300, 300, 620, 380, 900, 280, 1200, 360, 1200, 675, 0, 675], colour($image, '#9bb58f'));
imagefilledpolygon($image, [520, 675, 600, 430, 640, 430, 780, 675], colour($image, '#c8a978'));
foreach ([[120, 470], [250, 430], [380, 480], [860, 420], [990, 460], [1110, 430]] as [$x, $y]) {
    imagefilledrectangle($image, $x - 6, $y, $x + 6, $y + 60, colour($image, '#5b4330'));
    imagefilledpolygon($image, [$x - 50, $y + 10, $x, $y - 120, $x + 50, $y + 10], colour($image, '#2f5d43'));
}
imagepng($image, $directory . 'caminho-florestal.png', 9);

echo "Ilustrações geradas em {$directory}\n";
