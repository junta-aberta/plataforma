<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Files;

use GdImage;

/**
 * Public images in the sizes each use needs (thumbnail, grid, large) and for
 * screens of different densities.
 *
 * When an image is stored, smaller copies are made next to it, one for each of
 * WIDTHS below its own width: `tenants/1/news/<uuid>.jpg` gets
 * `tenants/1/news/<uuid>-640w.jpg`, ... (same type, same proportion; the crops
 * are made by the page with object-fit and the point of interest). The pages
 * list them in `srcset` (App\View\Helper\Images) and the browser picks the one
 * for the space and the screen. The copies are not records of `files`: they
 * belong to the original and are deleted with it (delete()).
 */
class ResponsiveImages {

/**
 * Widths of the copies (px).
 *
 * @var array<int, int>
 */
    public const WIDTHS = [320, 640, 960, 1280, 1920];

/**
 * Smallest size for the large use (the large highlight, the top of a news
 * item's page): half of a 1200 px row on a screen of density 2.
 *
 * @var int
 */
    public const LARGE_MIN_WIDTH = 1200;

/**
 * Smallest height for the large use.
 *
 * @var int
 */
    public const LARGE_MIN_HEIGHT = 675;

/**
 * Proportions (width / height) that a large crop keeps without losing too much:
 * from 4:3 to 2:1.
 *
 * @var array{0: float, 1: float}
 */
    public const LARGE_RATIO = [1.3, 2.1];

/**
 * Maximum size of an image sent for a content (news, highlights, ...).
 *
 * @var int
 */
    public const MAX_UPLOAD_BYTES = 8 * 1024 * 1024;

/**
 * Larger images are kept as sent, without copies (memory of the server).
 *
 * @var int
 */
    private const MAX_PIXELS = 40000000;

/**
 * Makes the copies of a stored public image and gives its size. An image
 * rotated by its EXIF data (photos from phones) is turned upright in the
 * copies, as browsers show the original.
 *
 * @param string $path Key in the public store (as stored in a column).
 * @return array{width: int, height: int}|null Size shown, or null if it is not an image.
 */
    public static function generate(string $path): ?array {
        $file = FileStorage::localPath($path, FileStorage::PUBLIC);
        $info = $file !== null ? @getimagesize($file) : false;
        if ($info === false) {
            return null;
        }
        [$width, $height] = $info;
        $orientation = self::_orientation($file, (int)$info[2]);
        $turned = in_array($orientation, [5, 6, 7, 8], true);
        $size = $turned ? ['width' => $height, 'height' => $width] : ['width' => $width, 'height' => $height];
        if ($width * $height > self::MAX_PIXELS) {
            return $size;
        }
        $image = @imagecreatefromstring((string)file_get_contents($file));
        if (!$image instanceof GdImage) {
            return $size;
        }
        $image = self::_upright($image, $orientation);
        foreach (self::widthsFor($size['width']) as $copyWidth) {
            $copy = imagescale($image, $copyWidth, -1, IMG_BICUBIC);
            if ($copy === false) {
                continue;
            }
            FileStorage::putKey(self::_encode($copy, (int)$info[2]), self::variantPath($path, $copyWidth), FileStorage::PUBLIC, (string)$info['mime']);
        }

        return $size;
    }

/**
 * Path of the copy of an image with a width.
 *
 * @param string $path Path of the original.
 * @param int $width Width of the copy.
 * @return string
 */
    public static function variantPath(string $path, int $width): string {
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return substr($path, 0, -strlen($extension) - 1) . '-' . $width . 'w.' . $extension;
    }

/**
 * Path of the copy of an image closest to a width (the smallest one that is
 * at least as wide), or the original when it has no such copy.
 *
 * @param string $path Path of the original.
 * @param int|null $width Width of the original.
 * @param int $wanted Width wanted.
 * @return string
 */
    public static function pathFor(string $path, ?int $width, int $wanted): string {
        foreach (self::widthsFor($width) as $copyWidth) {
            if ($copyWidth >= $wanted) {
                return self::variantPath($path, $copyWidth);
            }
        }

        return $path;
    }

/**
 * Widths of the copies of an image of a width (those smaller than it).
 *
 * @param int|null $width Width of the original (null: unknown, no copies).
 * @return array<int, int>
 */
    public static function widthsFor(?int $width): array {
        if ($width === null || $width <= 0) {
            return [];
        }

        return array_values(array_filter(self::WIDTHS, fn (int $copyWidth) => $copyWidth < $width));
    }

/**
 * Value of the srcset attribute: the copies and the original, by width.
 *
 * @param string $path Path of the original (relative to public/).
 * @param int|null $width Width of the original (null: only the original).
 * @return string '' when the width is unknown.
 */
    public static function srcset(string $path, ?int $width): string {
        if ($width === null || $width <= 0) {
            return '';
        }
        $candidates = [];
        foreach (self::widthsFor($width) as $copyWidth) {
            $candidates[] = FileStorage::url(self::variantPath($path, $copyWidth)) . ' ' . $copyWidth . 'w';
        }
        $candidates[] = FileStorage::url($path) . ' ' . $width . 'w';

        return implode(', ', $candidates);
    }

/**
 * Whether an image is good for the large use: big enough and with a
 * proportion that a wide crop keeps.
 *
 * @param int|null $width Width.
 * @param int|null $height Height.
 * @return bool
 */
    public static function isLargeEnough(?int $width, ?int $height): bool {
        if (!$width || !$height) {
            return false;
        }
        $ratio = $width / $height;

        return $width >= self::LARGE_MIN_WIDTH && $height >= self::LARGE_MIN_HEIGHT
            && $ratio >= self::LARGE_RATIO[0] && $ratio <= self::LARGE_RATIO[1];
    }

/**
 * Warning for the management when an image is not good for the large use (pt-PT).
 *
 * @param int|null $width Width.
 * @param int|null $height Height.
 * @return string|null Null when it is.
 */
    public static function largeUseWarning(?int $width, ?int $height): ?string {
        if (!$width || !$height || self::isLargeEnough($width, $height)) {
            return null;
        }
        if ($width < self::LARGE_MIN_WIDTH || $height < self::LARGE_MIN_HEIGHT) {
            return sprintf('A imagem tem %d × %d píxeis: para aparecer em grande são precisos pelo menos %d × %d. Assim aparece só em tamanho pequeno.', $width, $height, self::LARGE_MIN_WIDTH, self::LARGE_MIN_HEIGHT);
        }

        return sprintf('A imagem tem %d × %d píxeis: é demasiado %s para aparecer em grande (use uma imagem na horizontal, entre 4:3 e 2:1). Assim aparece só em tamanho pequeno.', $width, $height, $width / $height < self::LARGE_RATIO[0] ? 'alta' : 'estreita');
    }

/**
 * Deletes a public image of the current tenant and its copies.
 *
 * @param string|null $path Path relative to public/ ('' or null: nothing).
 * @return void
 */
    public static function delete(?string $path): void {
        if ((string)$path === '') {
            return;
        }
        foreach (self::WIDTHS as $copyWidth) {
            FileStorage::deleteKey(self::variantPath((string)$path, $copyWidth), FileStorage::PUBLIC);
        }
        FileStorage::deletePublic($path);
    }

/**
 * EXIF orientation of a JPEG (1 when none).
 *
 * @param string $file Absolute path.
 * @param int $type IMAGETYPE_* constant.
 * @return int
 */
    private static function _orientation(string $file, int $type): int {
        if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
            return 1;
        }
        $exif = @exif_read_data($file);

        return is_array($exif) ? (int)($exif['Orientation'] ?? 1) : 1;
    }

/**
 * The image turned as its EXIF orientation says.
 *
 * @param \GdImage $image Image.
 * @param int $orientation EXIF orientation (1 to 8).
 * @return \GdImage
 */
    private static function _upright(GdImage $image, int $orientation): GdImage {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };
        if ($angle !== 0) {
            $turned = imagerotate($image, $angle, 0);
            if ($turned !== false) {
                return $turned;
            }
        }

        return $image;
    }

/**
 * Encodes a copy in the type of the original (JPEG, PNG or WebP).
 *
 * @param \GdImage $image Copy.
 * @param int $type IMAGETYPE_* constant of the original.
 * @return string The bytes.
 */
    private static function _encode(GdImage $image, int $type): string {
        ob_start();
        if ($type === IMAGETYPE_PNG) {
            imagesavealpha($image, true);
            imagepng($image, null, 8);
        } elseif ($type === IMAGETYPE_WEBP) {
            imagesavealpha($image, true);
            imagewebp($image, null, 80);
        } else {
            imageinterlace($image, true);
            imagejpeg($image, null, 82);
        }

        return (string)ob_get_clean();
    }

}
