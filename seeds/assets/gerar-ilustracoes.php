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

// Playground, another corner: a seesaw and a spring rider on the soft flooring (16:9).
$image = canvas(1200, 675, '#e4eef6');
imagefilledrectangle($image, 0, 500, 1200, 675, colour($image, '#3f8f6b'));
imagefilledrectangle($image, 80, 470, 1120, 540, colour($image, '#c95b3c'));
imagefilledpolygon($image, [330, 470, 370, 400, 410, 470], colour($image, '#2f4a66'));
imagefilledpolygon($image, [128, 440, 608, 340, 612, 362, 132, 462], colour($image, '#f2b33d'));
foreach ([150, 590] as $x) {
    $y = 450 - (int)(($x - 130) * 100 / 480);
    imagefilledrectangle($image, $x - 6, $y - 50, $x + 6, $y - 10, colour($image, '#2f4a66'));
    imagefilledrectangle($image, $x - 22, $y - 56, $x + 22, $y - 46, colour($image, '#2f4a66'));
}
for ($turn = 0; $turn < 6; $turn++) {
    imagefilledellipse($image, 860, 460 - $turn * 14, 70, 16, colour($image, $turn % 2 ? '#6b7f92' : '#8fa1b3'));
}
imagefilledellipse($image, 860, 330, 190, 90, colour($image, '#3f9fcf'));
imagefilledellipse($image, 940, 280, 80, 80, colour($image, '#3f9fcf'));
imagefilledellipse($image, 955, 270, 14, 14, colour($image, '#1f2f3f'));
imagefilledrectangle($image, 820, 300, 830, 350, colour($image, '#f2b33d'));
imagefilledrectangle($image, 790, 296, 860, 306, colour($image, '#f2b33d'));
imagepng($image, $directory . 'parque-baloico.png', 9);

// Playground entrance: a low fence with a gate, a bench and a young tree (16:9).
$image = canvas(1200, 675, '#e4eef6');
imagefilledrectangle($image, 0, 470, 1200, 675, colour($image, '#3f8f6b'));
imagefilledrectangle($image, 0, 560, 1200, 675, colour($image, '#c9c2b4'));
for ($x = 20; $x < 1200; $x += 36) {
    if ($x > 520 && $x < 680) {
        continue;
    }
    imagefilledrectangle($image, $x, 400, $x + 14, 540, colour($image, '#2f4a66'));
}
imagefilledrectangle($image, 0, 420, 520, 432, colour($image, '#2f4a66'));
imagefilledrectangle($image, 690, 420, 1200, 432, colour($image, '#2f4a66'));
imagefilledrectangle($image, 0, 500, 520, 512, colour($image, '#2f4a66'));
imagefilledrectangle($image, 690, 500, 1200, 512, colour($image, '#2f4a66'));
imagefilledrectangle($image, 520, 380, 534, 560, colour($image, '#f2b33d'));
imagefilledrectangle($image, 676, 380, 690, 560, colour($image, '#f2b33d'));
imagefilledrectangle($image, 840, 470, 1040, 486, colour($image, '#8a5a3c'));
imagefilledrectangle($image, 840, 430, 1040, 446, colour($image, '#8a5a3c'));
imagefilledrectangle($image, 856, 486, 868, 540, colour($image, '#2b3338'));
imagefilledrectangle($image, 1012, 486, 1024, 540, colour($image, '#2b3338'));
imagefilledrectangle($image, 236, 250, 252, 560, colour($image, '#6b4a2e'));
imagefilledellipse($image, 244, 250, 200, 220, colour($image, '#5f8b7c'));
imagepng($image, $directory . 'parque-entrada.png', 9);

// Garden fountain: a round basin with a jet, benches and trimmed hedges (16:9).
$image = canvas(1200, 675, '#e6eee9');
imagefilledrectangle($image, 0, 430, 1200, 675, colour($image, '#d8cdb8'));
imagefilledrectangle($image, 0, 430, 1200, 470, colour($image, '#7fa68c'));
imagefilledellipse($image, 600, 520, 520, 150, colour($image, '#b9ae98'));
imagefilledellipse($image, 600, 515, 470, 120, colour($image, '#6fa8c8'));
imagefilledrectangle($image, 585, 340, 615, 515, colour($image, '#b9ae98'));
imagefilledellipse($image, 600, 340, 140, 36, colour($image, '#b9ae98'));
imagefilledellipse($image, 600, 330, 110, 20, colour($image, '#6fa8c8'));
for ($drop = 0; $drop < 9; $drop++) {
    imagefilledellipse($image, 600, 300 - $drop * 18, 14 - $drop, 18, colour($image, '#a9d2e8'));
}
foreach ([[60, 260], [940, 260]] as [$x, $w]) {
    imagefilledrectangle($image, $x, 380, $x + $w - 60, 440, colour($image, '#1f5e4c'));
}
foreach ([140, 1000] as $x) {
    imagefilledrectangle($image, $x, 560, $x + 160, 574, colour($image, '#8a5a3c'));
    imagefilledrectangle($image, $x + 12, 574, $x + 22, 610, colour($image, '#2b3338'));
    imagefilledrectangle($image, $x + 138, 574, $x + 148, 610, colour($image, '#2b3338'));
}
imagepng($image, $directory . 'jardim-fonte.png', 9);

// Garden beds with drip irrigation: rows of flowers and the brown pipe (16:9).
$image = canvas(1200, 675, '#e6eee9');
imagefilledrectangle($image, 0, 300, 1200, 675, colour($image, '#9a7a56'));
$flowers = ['#e86a5a', '#f2b33d', '#c76fb0', '#f4f1ea'];
foreach ([360, 460, 560] as $row => $y) {
    imagefilledrectangle($image, 0, $y + 30, 1200, $y + 34, colour($image, '#3b2a1c'));
    for ($x = 40 + $row * 30; $x < 1200; $x += 90) {
        imagefilledellipse($image, $x, $y, 70, 50, colour($image, '#4f8a5c'));
        imagefilledellipse($image, $x - 14, $y - 10, 20, 20, colour($image, $flowers[(intdiv($x, 90) + $row) % 4]));
        imagefilledellipse($image, $x + 14, $y - 6, 18, 18, colour($image, $flowers[(intdiv($x, 90) + $row + 1) % 4]));
        imagefilledellipse($image, $x + 4, $y + 32, 8, 6, colour($image, '#6fa8c8'));
    }
}
imagefilledrectangle($image, 0, 250, 1200, 300, colour($image, '#7fa68c'));
foreach ([200, 620, 1000] as $x) {
    imagefilledrectangle($image, $x - 10, 120, $x + 10, 280, colour($image, '#6b4a2e'));
    imagefilledellipse($image, $x, 130, 150, 150, colour($image, '#1f5e4c'));
}
imagepng($image, $directory . 'jardim-canteiros.png', 9);

// Footbridge over a stream between pines, on the forest path (16:9).
$image = canvas(1200, 675, '#eaf0ea');
imagefilledpolygon($image, [0, 380, 400, 300, 800, 350, 1200, 290, 1200, 675, 0, 675], colour($image, '#9bb58f'));
imagefilledpolygon($image, [420, 675, 520, 420, 600, 420, 760, 675], colour($image, '#6fa8c8'));
imagefilledrectangle($image, 360, 470, 860, 500, colour($image, '#8a5a3c'));
for ($x = 370; $x < 860; $x += 40) {
    imagefilledrectangle($image, $x, 420, $x + 8, 470, colour($image, '#6b4a2e'));
}
imagefilledrectangle($image, 360, 416, 860, 426, colour($image, '#6b4a2e'));
imagefilledpolygon($image, [0, 520, 360, 470, 360, 500, 0, 560], colour($image, '#c8a978'));
imagefilledpolygon($image, [860, 470, 1200, 500, 1200, 540, 860, 500], colour($image, '#c8a978'));
foreach ([[100, 380], [230, 340], [960, 330], [1090, 370]] as [$x, $y]) {
    imagefilledrectangle($image, $x - 6, $y, $x + 6, $y + 60, colour($image, '#5b4330'));
    imagefilledpolygon($image, [$x - 50, $y + 10, $x, $y - 120, $x + 50, $y + 10], colour($image, '#2f5d43'));
}
imagepng($image, $directory . 'caminho-ponte.png', 9);

// Viewpoint at the end of the walk: a bench facing the valley and the hills (16:9).
$image = canvas(1200, 675, '#f3e6cf');
imagefilledpolygon($image, [0, 330, 260, 260, 520, 310, 800, 230, 1200, 300, 1200, 675, 0, 675], colour($image, '#b6c7a6'));
imagefilledpolygon($image, [0, 420, 300, 370, 640, 410, 960, 350, 1200, 400, 1200, 675, 0, 675], colour($image, '#8fae84'));
imagefilledellipse($image, 930, 160, 120, 120, colour($image, '#fbf1d8'));
imagefilledpolygon($image, [0, 520, 700, 480, 1200, 530, 1200, 675, 0, 675], colour($image, '#c8a978'));
imagefilledrectangle($image, 300, 520, 640, 540, colour($image, '#8a5a3c'));
imagefilledrectangle($image, 300, 470, 640, 488, colour($image, '#8a5a3c'));
imagefilledrectangle($image, 320, 540, 334, 600, colour($image, '#5b4330'));
imagefilledrectangle($image, 606, 540, 620, 600, colour($image, '#5b4330'));
imagefilledrectangle($image, 900, 430, 906, 560, colour($image, '#2b3338'));
imagefilledrectangle($image, 860, 430, 950, 470, colour($image, '#1f5e4c'));
imagepng($image, $directory . 'caminho-miradouro.png', 9);

echo "Ilustrações geradas em {$directory}\n";

// Cover of the demonstration (style "photo"): a village of white houses with
// red roofs and a church on a hill, a river through the fields; the village on
// the right, beside the panel of the title and the search (16:9, 1920 wide).
$width = 1920;
$height = 1080;
$image = canvas($width, $height, '#76aade');
$rgb = fn (int $r, int $g, int $b): int => imagecolorallocate($image, $r, $g, $b);
$mix = fn (array $a, array $b, float $t): array => [(int)($a[0] + ($b[0] - $a[0]) * $t), (int)($a[1] + ($b[1] - $a[1]) * $t), (int)($a[2] + ($b[2] - $a[2]) * $t)];
for ($y = 0; $y < $height; $y++) {
    imageline($image, 0, $y, $width, $y, $rgb(...$mix([118, 170, 222], [246, 222, 186], min(1, $y / 700))));
}
for ($r = 150; $r > 0; $r -= 3) {
    imagefilledellipse($image, 620, 300, $r * 2, $r * 2, $rgb(...$mix([255, 244, 214], [246, 222, 186], $r / 150)));
}
imagefilledellipse($image, 620, 300, 120, 120, $rgb(255, 250, 232));
foreach ([[1500, 170], [1620, 190], [1560, 150], [1000, 110], [1110, 130], [1060, 90]] as [$x, $y]) {
    imagefilledellipse($image, $x, $y, 220, 80, $rgb(250, 250, 248));
}
$hill = function (int $base, int $amplitude, float $frequency, float $phase, array $top, array $bottom) use ($image, $width, $height, $rgb, $mix): void {
    for ($x = 0; $x < $width; $x++) {
        $crest = (int)($base + $amplitude * sin($x * $frequency + $phase) + $amplitude * 0.4 * sin($x * $frequency * 2.3 + $phase * 1.7));
        for ($y = $crest; $y < $height; $y += 2) {
            imageline($image, $x, $y, $x, $y + 1, $rgb(...$mix($top, $bottom, min(1, ($y - $crest) / 400))));
        }
    }
};
$hill(560, 40, 0.004, 0.5, [150, 176, 160], [120, 150, 130]);
$hill(640, 55, 0.003, 2.1, [112, 156, 96], [82, 128, 70]);
foreach ([[940, 650], [1020, 640], [1100, 655], [1180, 648], [1440, 660], [1520, 650], [1600, 664], [1680, 672], [1240, 648]] as $i => [$x, $y]) {
    $w = 64 + ($i % 3) * 10;
    $h = 46 + ($i % 2) * 10;
    imagefilledrectangle($image, $x, $y - $h, $x + $w, $y, $rgb(246, 242, 232));
    imagefilledpolygon($image, [$x - 6, $y - $h, $x + intdiv($w, 2), $y - $h - 28, $x + $w + 6, $y - $h], $rgb(184, 84, 52));
    imagefilledrectangle($image, $x + 12, $y - $h + 14, $x + 24, $y - $h + 28, $rgb(70, 90, 110));
    imagefilledrectangle($image, $x + $w - 26, $y - 18, $x + $w - 14, $y, $rgb(120, 80, 50));
}
imagefilledrectangle($image, 1320, 560, 1420, 660, $rgb(250, 248, 240));
imagefilledpolygon($image, [1310, 560, 1370, 520, 1430, 560], $rgb(176, 78, 48));
imagefilledrectangle($image, 1340, 470, 1380, 560, $rgb(250, 248, 240));
imagefilledpolygon($image, [1334, 470, 1360, 430, 1386, 470], $rgb(176, 78, 48));
imagefilledrectangle($image, 1354, 488, 1366, 506, $rgb(70, 80, 90));
imagefilledrectangle($image, 1358, 618, 1382, 660, $rgb(110, 74, 46));
$hill(760, 50, 0.0025, 4.0, [96, 146, 74], [62, 110, 54]);
for ($y = 800; $y < $height; $y++) {
    $t = ($y - 800) / 280;
    $centre = (int)(960 + 260 * sin($y * 0.012));
    $half = (int)(30 + 220 * $t);
    imageline($image, $centre - $half, $y, $centre + $half, $y, $rgb(...$mix([150, 196, 222], [96, 150, 190], $t)));
}
foreach ([[180, 820, 90], [260, 860, 100], [1620, 830, 80], [1720, 870, 85], [1820, 840, 105], [420, 760, 105], [1480, 760, 107], [120, 900, 97], [1560, 920, 73]] as [$x, $y, $s]) {
    imagefilledrectangle($image, $x - 6, $y, $x + 6, $y + intdiv($s, 2), $rgb(96, 70, 46));
    imagefilledellipse($image, $x, $y, $s, (int)($s * 1.2), $rgb(54, 104, 52));
    imagefilledellipse($image, $x - intdiv($s, 5), $y - intdiv($s, 5), (int)($s * 0.6), (int)($s * 0.6), $rgb(70, 124, 62));
}
imagejpeg($image, $directory . 'capa.jpg', 86);
