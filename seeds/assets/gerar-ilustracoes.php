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

// Documents online: a laptop on a desk with a certificate and its seal on the
// screen, and the printed copy beside it (16:9).
$image = canvas(1200, 675, '#e3ebf2');
imagefilledrectangle($image, 0, 500, 1200, 675, colour($image, '#b98a5e'));
imagefilledrectangle($image, 0, 500, 1200, 512, colour($image, '#a2744b'));
imagefilledrectangle($image, 300, 120, 840, 470, colour($image, '#2f3a44'));
imagefilledrectangle($image, 320, 140, 820, 450, colour($image, '#f7f9fb'));
imagefilledpolygon($image, [240, 470, 900, 470, 950, 520, 190, 520], colour($image, '#56626d'));
imagefilledrectangle($image, 520, 486, 620, 500, colour($image, '#3c4650'));
imagefilledrectangle($image, 380, 170, 760, 196, colour($image, '#1f5f8b'));
for ($line = 0; $line < 6; $line++) {
    imagefilledrectangle($image, 380, 230 + $line * 28, $line === 5 ? 600 : 760, 242 + $line * 28, colour($image, '#c3ccd4'));
}
imagefilledellipse($image, 720, 400, 70, 70, colour($image, '#b8362e'));
imagefilledellipse($image, 720, 400, 44, 44, colour($image, '#d9584f'));
imagesetthickness($image, 8);
imageline($image, 704, 400, 716, 414, colour($image, '#ffffff'));
imageline($image, 716, 414, 740, 386, colour($image, '#ffffff'));
imagesetthickness($image, 1);
imagefilledpolygon($image, [960, 380, 1100, 360, 1130, 540, 990, 560], colour($image, '#fbfaf5'));
for ($line = 0; $line < 5; $line++) {
    imageline($image, 985, 410 + $line * 24, 1095, 395 + $line * 24, colour($image, '#b8c0c8'));
}
imagefilledrectangle($image, 80, 400, 150, 500, colour($image, '#2f6f5e'));
imagefilledellipse($image, 115, 380, 110, 90, colour($image, '#4f9a6e'));
imagepng($image, $directory . 'atestados-online.png', 9);

// Street lighting at night: a row of lamps, one of them off (16:9).
$image = canvas(1200, 675, '#1b2540');
foreach ([[120, 80], [340, 140], [610, 60], [880, 120], [1080, 70], [480, 170], [960, 200]] as [$x, $y]) {
    imagefilledellipse($image, $x, $y, 6, 6, colour($image, '#e8e3d3'));
}
imagefilledellipse($image, 1040, 130, 90, 90, colour($image, '#f2ecd6'));
imagefilledellipse($image, 1062, 118, 80, 80, colour($image, '#1b2540'));
imagefilledrectangle($image, 0, 470, 1200, 520, colour($image, '#8d8a80'));
imagefilledrectangle($image, 0, 520, 1200, 675, colour($image, '#30353c'));
for ($x = 30; $x < 1200; $x += 200) {
    imagefilledrectangle($image, $x, 592, $x + 110, 602, colour($image, '#d9d6cc'));
}
foreach ([180, 480, 780, 1080] as $number => $x) {
    $off = $number === 2;
    if (!$off) {
        imagefilledpolygon($image, [$x - 10, 200, $x - 110, 520, $x + 130, 520, $x + 30, 200], colour($image, '#3a4258'));
        imagefilledellipse($image, $x + 10, 520, 240, 40, colour($image, '#6b6a5a'));
    }
    imagefilledrectangle($image, $x - 6, 200, $x + 6, 500, colour($image, '#151a22'));
    imagefilledrectangle($image, $x - 6, 196, $x + 46, 206, colour($image, '#151a22'));
    imagefilledellipse($image, $x + 30, 214, 50, 26, colour($image, $off ? '#4a5160' : '#f6d36b'));
}
imagefilledpolygon($image, [770, 470, 800, 380, 830, 470], colour($image, '#e86a1f'));
imagefilledrectangle($image, 784, 420, 816, 432, colour($image, '#f4f1ea'));
imagepng($image, $directory . 'iluminacao-avaria.png', 9);

// Transport on request: a small van on a country road between hills (16:9).
$image = canvas(1200, 675, '#cfe3ef');
imagefilledellipse($image, 260, 520, 900, 380, colour($image, '#9cc58a'));
imagefilledellipse($image, 950, 540, 1000, 420, colour($image, '#86b673'));
imagefilledrectangle($image, 0, 470, 1200, 675, colour($image, '#79a866'));
imagefilledrectangle($image, 0, 500, 1200, 600, colour($image, '#5e6469'));
for ($x = 20; $x < 1200; $x += 160) {
    imagefilledrectangle($image, $x, 546, $x + 80, 554, colour($image, '#eeeae0'));
}
imagefilledrectangle($image, 380, 340, 820, 520, colour($image, '#f4f1ea'));
imagefilledpolygon($image, [820, 340, 880, 340, 920, 430, 920, 520, 820, 520], colour($image, '#f4f1ea'));
imagefilledpolygon($image, [828, 352, 872, 352, 902, 428, 828, 428], colour($image, '#9fc6dd'));
foreach ([410, 520, 630, 740] as $x) {
    imagefilledrectangle($image, $x, 362, $x + 80, 420, colour($image, '#9fc6dd'));
}
imagefilledrectangle($image, 380, 450, 920, 468, colour($image, '#1f7a6d'));
imagefilledrectangle($image, 905, 480, 925, 496, colour($image, '#f6d36b'));
foreach ([480, 820] as $x) {
    imagefilledellipse($image, $x, 522, 86, 86, colour($image, '#22272c'));
    imagefilledellipse($image, $x, 522, 36, 36, colour($image, '#9aa2a8'));
}
imagefilledrectangle($image, 140, 360, 150, 500, colour($image, '#4d5358'));
imagefilledrectangle($image, 100, 320, 190, 380, colour($image, '#1f5f8b'));
imagefilledrectangle($image, 118, 336, 172, 364, colour($image, '#f4f1ea'));
foreach ([[1020, 360, 90], [1110, 380, 70], [60, 420, 80]] as [$x, $y, $s]) {
    imagefilledrectangle($image, $x - 6, $y, $x + 6, $y + $s, colour($image, '#6b4a32'));
    imagefilledellipse($image, $x, $y, $s, (int)($s * 1.3), colour($image, '#3f7a45'));
}
imagepng($image, $directory . 'transporte-pedido.png', 9);

// Notices of the junta: a glazed notice board on a wall, with pinned sheets (16:9).
$image = canvas(1200, 675, '#ece4d6');
for ($y = 40; $y < 675; $y += 80) {
    imageline($image, 0, $y, 1200, $y, colour($image, '#ddd3c2'));
}
imagefilledrectangle($image, 0, 600, 1200, 675, colour($image, '#a89a86'));
imagefilledrectangle($image, 220, 90, 980, 560, colour($image, '#5b4632'));
imagefilledrectangle($image, 244, 114, 956, 536, colour($image, '#c9a87e'));
$sheets = [[280, 150, 470, 400], [500, 140, 690, 330], [720, 160, 910, 420], [520, 360, 700, 510], [290, 430, 470, 520]];
foreach ($sheets as $number => [$left, $top, $right, $bottom]) {
    imagefilledrectangle($image, $left + 6, $top + 6, $right + 6, $bottom + 6, colour($image, '#a58a64'));
    imagefilledrectangle($image, $left, $top, $right, $bottom, colour($image, '#fbfaf5'));
    imagefilledrectangle($image, $left + 20, $top + 24, $right - 20, $top + 40, colour($image, $number === 0 ? '#1f5f8b' : '#6d7780'));
    for ($line = $top + 60; $line < $bottom - 20; $line += 22) {
        imagefilledrectangle($image, $left + 20, $line, $right - 30, $line + 6, colour($image, '#c3ccd4'));
    }
    imagefilledellipse($image, (int)(($left + $right) / 2), $top + 8, 16, 16, colour($image, '#b8362e'));
}
imagefilledellipse($image, 430, 360, 50, 50, colour($image, '#b8362e'));
imagefilledellipse($image, 430, 360, 30, 30, colour($image, '#d9584f'));
imagesetthickness($image, 3);
imagepolygon($image, [244, 114, 956, 114, 956, 536, 244, 536], colour($image, '#e8eef2'));
imageline($image, 300, 114, 244, 200, colour($image, '#f4f7f9'));
imageline($image, 380, 114, 244, 320, colour($image, '#f4f7f9'));
imagesetthickness($image, 1);
imagepng($image, $directory . 'editais-quadro.png', 9);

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

// A chapel on a granite platform, with a bell gable, a cross and two trees (places of interest).
$image = canvas(1200, 675, '#d7e7f1');
imagefilledrectangle($image, 0, 520, 1200, 675, colour($image, '#8fb07a'));
imagefilledrectangle($image, 330, 470, 870, 540, colour($image, '#a7a29a'));
for ($x = 330; $x < 870; $x += 60) {
    imageline($image, $x, 470, $x, 540, colour($image, '#8d8880'));
}
imageline($image, 330, 505, 870, 505, colour($image, '#8d8880'));
foreach ([0, 1, 2] as $step) {
    imagefilledrectangle($image, 540 - $step * 20, 540 + $step * 22, 660 + $step * 20, 562 + $step * 22, colour($image, '#b9b4ab'));
}
imagefilledrectangle($image, 420, 260, 780, 470, colour($image, '#f6f3ec'));
imagefilledpolygon($image, [400, 262, 600, 150, 800, 262], colour($image, '#b5542f'));
imagefilledrectangle($image, 565, 90, 635, 170, colour($image, '#f6f3ec'));
imagefilledpolygon($image, [555, 92, 600, 60, 645, 92], colour($image, '#b5542f'));
imagefilledellipse($image, 600, 128, 34, 40, colour($image, '#5b6670'));
imagefilledrectangle($image, 596, 20, 604, 62, colour($image, '#4c4c4c'));
imagefilledrectangle($image, 584, 32, 616, 40, colour($image, '#4c4c4c'));
imagefilledrectangle($image, 555, 350, 645, 470, colour($image, '#7a3f2a'));
imagefilledellipse($image, 600, 350, 90, 60, colour($image, '#7a3f2a'));
imagefilledellipse($image, 480, 330, 40, 40, colour($image, '#5b6670'));
imagefilledellipse($image, 720, 330, 40, 40, colour($image, '#5b6670'));
foreach ([[200, 300, 170], [1010, 320, 150]] as [$x, $y, $size]) {
    imagefilledrectangle($image, $x - 10, $y + 60, $x + 10, 540, colour($image, '#6b4b30'));
    imagefilledellipse($image, $x, $y, $size, (int)($size * 1.4), colour($image, '#3f7a45'));
    imagefilledellipse($image, $x - 25, $y - 30, (int)($size * 0.6), (int)($size * 0.6), colour($image, '#4f8f52'));
}
imagepng($image, $directory . 'capela.png', 9);

// A granite watermill over a stream, with the wheel and the mountains behind (places of interest).
$image = canvas(1200, 675, '#dbe9ef');
imagefilledpolygon($image, [0, 330, 260, 200, 520, 310, 760, 180, 1000, 290, 1200, 220, 1200, 420, 0, 420], colour($image, '#9fb8a4'));
imagefilledrectangle($image, 0, 400, 1200, 675, colour($image, '#86ab6c'));
imagefilledpolygon($image, [0, 600, 300, 540, 700, 560, 1200, 520, 1200, 675, 0, 675], colour($image, '#6f9fc4'));
imageline($image, 120, 610, 260, 600, colour($image, '#d6e6f2'));
imageline($image, 760, 575, 940, 565, colour($image, '#d6e6f2'));
imagefilledrectangle($image, 380, 300, 760, 540, colour($image, '#a9a297'));
for ($y = 300; $y < 540; $y += 40) {
    imageline($image, 380, $y, 760, $y, colour($image, '#928b80'));
    for ($x = 380 + (intdiv($y, 40) % 2) * 40; $x < 760; $x += 80) {
        imageline($image, $x, $y, $x, $y + 40, colour($image, '#928b80'));
    }
}
imagefilledpolygon($image, [360, 302, 570, 210, 780, 302], colour($image, '#9a4a2c'));
imagefilledrectangle($image, 530, 420, 600, 540, colour($image, '#6b4b30'));
imagefilledrectangle($image, 650, 360, 700, 400, colour($image, '#4f5a63'));
imagefilledellipse($image, 820, 500, 200, 200, colour($image, '#6b4b30'));
imagefilledellipse($image, 820, 500, 150, 150, colour($image, '#86ab6c'));
for ($angle = 0; $angle < 360; $angle += 30) {
    imageline($image, 820, 500, (int)(820 + 100 * cos(deg2rad($angle))), (int)(500 + 100 * sin(deg2rad($angle))), colour($image, '#5a3f28'));
}
imagefilledellipse($image, 820, 500, 30, 30, colour($image, '#5a3f28'));
foreach ([[160, 380, 140], [1060, 400, 120]] as [$x, $y, $size]) {
    imagefilledrectangle($image, $x - 8, $y + 50, $x + 8, 470, colour($image, '#6b4b30'));
    imagefilledellipse($image, $x, $y, $size, (int)($size * 1.3), colour($image, '#3f7a45'));
}
imagepng($image, $directory . 'moinho.png', 9);

// Emblems of the sample associations (fictitious, square, on white): a ball
// for the sports club, a lyre for the band, a tent for the scouts' group and
// a heart for the social centre.
$image = canvas(480, 480, '#ffffff');
imagefilledellipse($image, 240, 240, 440, 440, colour($image, '#1f5a96'));
imagefilledellipse($image, 240, 240, 380, 380, colour($image, '#ffffff'));
imagefilledellipse($image, 240, 240, 250, 250, colour($image, '#1f5a96'));
imagefilledellipse($image, 240, 240, 230, 230, colour($image, '#ffffff'));
$pentagon = [];
for ($corner = 0; $corner < 5; $corner++) {
    $pentagon[] = (int)(240 + 55 * cos(deg2rad(-90 + 72 * $corner)));
    $pentagon[] = (int)(240 + 55 * sin(deg2rad(-90 + 72 * $corner)));
}
imagefilledpolygon($image, $pentagon, colour($image, '#1f5a96'));
for ($corner = 0; $corner < 5; $corner++) {
    $angle = deg2rad(-90 + 72 * $corner);
    imagesetthickness($image, 8);
    imageline($image, (int)(240 + 55 * cos($angle)), (int)(240 + 55 * sin($angle)), (int)(240 + 115 * cos($angle)), (int)(240 + 115 * sin($angle)), colour($image, '#1f5a96'));
}
imagesetthickness($image, 1);
imagepng($image, $directory . 'associacao-desportiva.png', 9);

$image = canvas(480, 480, '#ffffff');
imagefilledellipse($image, 240, 240, 440, 440, colour($image, '#8a2f3b'));
imagefilledellipse($image, 240, 240, 400, 400, colour($image, '#f6e7c8'));
imagesetthickness($image, 18);
imagearc($image, 170, 250, 120, 300, 100, 260, colour($image, '#8a2f3b'));
imagearc($image, 310, 250, 120, 300, 280, 80, colour($image, '#8a2f3b'));
imagesetthickness($image, 1);
imagefilledrectangle($image, 150, 380, 330, 400, colour($image, '#8a2f3b'));
imagefilledrectangle($image, 150, 110, 330, 126, colour($image, '#8a2f3b'));
foreach ([200, 240, 280] as $x) {
    imagefilledrectangle($image, $x - 3, 126, $x + 3, 380, colour($image, '#b8860b'));
}
imagepng($image, $directory . 'associacao-banda.png', 9);

$image = canvas(480, 480, '#ffffff');
imagefilledellipse($image, 240, 240, 440, 440, colour($image, '#2f6b3a'));
imagefilledellipse($image, 240, 240, 400, 400, colour($image, '#eef4e6'));
imagefilledpolygon($image, [90, 350, 240, 120, 390, 350], colour($image, '#2f6b3a'));
imagefilledpolygon($image, [200, 350, 240, 250, 280, 350], colour($image, '#eef4e6'));
imagefilledrectangle($image, 70, 350, 410, 366, colour($image, '#6b4b30'));
imagefilledellipse($image, 340, 150, 50, 50, colour($image, '#e0a526'));
imagepng($image, $directory . 'associacao-escuteiros.png', 9);

$image = canvas(480, 480, '#ffffff');
imagefilledellipse($image, 240, 240, 440, 440, colour($image, '#c2552d'));
imagefilledellipse($image, 240, 240, 400, 400, colour($image, '#fdf1ea'));
imagefilledellipse($image, 190, 205, 130, 130, colour($image, '#c2552d'));
imagefilledellipse($image, 290, 205, 130, 130, colour($image, '#c2552d'));
imagefilledpolygon($image, [130, 235, 240, 360, 350, 235], colour($image, '#c2552d'));
imagepng($image, $directory . 'associacao-centro-social.png', 9);

// A bronze bust on a granite pedestal in a garden (personalities: the
// monument to a fictitious poet; a geometric shape, not a likeness).
$image = canvas(900, 1200, '#dfe9ef');
imagefilledrectangle($image, 0, 900, 900, 1200, colour($image, '#86ab6c'));
imagefilledellipse($image, 150, 760, 260, 340, colour($image, '#4f8f52'));
imagefilledellipse($image, 760, 740, 280, 380, colour($image, '#3f7a45'));
imagefilledrectangle($image, 300, 700, 600, 1040, colour($image, '#a9a297'));
imagefilledrectangle($image, 270, 670, 630, 710, colour($image, '#928b80'));
imagefilledrectangle($image, 270, 1030, 630, 1070, colour($image, '#928b80'));
imagefilledrectangle($image, 360, 820, 540, 860, colour($image, '#7d766c'));
imagefilledpolygon($image, [300, 670, 340, 560, 560, 560, 600, 670], colour($image, '#6e5236'));
imagefilledrectangle($image, 410, 470, 490, 570, colour($image, '#6e5236'));
imagefilledellipse($image, 450, 400, 190, 230, colour($image, '#7a5c3d'));
imagefilledellipse($image, 420, 380, 60, 70, colour($image, '#8c6c4a'));
imagepng($image, $directory . 'personalidade-busto.png', 9);
