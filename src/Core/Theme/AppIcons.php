<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Theme;

use App\Core\Files\FileStorage;
use App\Core\Tenancy\Model\Entity\Tenant;
use GdImage;

/**
 * Icons of the installable app of a tenant's site (the web app manifest): the
 * coat of arms of the freguesia on a white square, as the phones put it on the
 * home screen.
 *
 * The squares are made from the coat of arms the first time the manifest asks
 * for them and kept next to it (`tenants/1/coat_of_arms/<uuid>.png` gets
 * `<uuid>-app-192.png`, `<uuid>-app-512.png` and `<uuid>-maskable-512.png`); a
 * new coat of arms has a new name, so it gets new icons. The "maskable" one
 * keeps the coat of arms inside the safe circle, for the launchers that cut
 * the icon in a shape of their own.
 *
 * A coat of arms in SVG (only from a seed: uploads are never SVG) is given as
 * is, for any size, because GD does not draw SVG. Without a coat of arms, the
 * symbol of the platform, as for the favicon.
 */
class AppIcons {

/**
 * Sizes of the square icons (px).
 *
 * @var array<int, int>
 */
    public const SIZES = [192, 512];

/**
 * Size of the maskable icon (px).
 *
 * @var int
 */
    public const MASKABLE_SIZE = 512;

/**
 * Part of the square taken by the coat of arms in a normal icon.
 *
 * @var float
 */
    private const FILL = 0.84;

/**
 * Part of the square taken by the coat of arms in the maskable icon (inside
 * the safe circle, 80% of the side).
 *
 * @var float
 */
    private const MASKABLE_FILL = 0.6;

/**
 * Icons of the platform's symbol (public/platform/), for a tenant without a
 * coat of arms.
 *
 * @var array<int, array{src: string, sizes: string, type: string}>
 */
    public const PLATFORM_ICONS = [
        ['src' => '/platform/simbolo-favicon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
        ['src' => '/platform/simbolo-favicon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
    ];

/**
 * The icons of the manifest of a tenant (making the squares that are missing).
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @return array<int, array<string, string>> Entries of the manifest's "icons".
 */
    public static function forTenant(Tenant $tenant): array {
        $path = (string)$tenant->coat_of_arms_path;
        if ($path === '' || !is_file(self::_file($path))) {
            return self::PLATFORM_ICONS;
        }
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg') {
            return [['src' => '/' . $path, 'sizes' => 'any', 'type' => 'image/svg+xml']];
        }
        $icons = [];
        foreach (self::SIZES as $size) {
            $iconPath = self::iconPath($path, 'app', $size);
            if (self::_make($path, $iconPath, $size, self::FILL)) {
                $icons[] = ['src' => '/' . $iconPath, 'sizes' => $size . 'x' . $size, 'type' => 'image/png', 'purpose' => 'any'];
            }
        }
        $maskablePath = self::iconPath($path, 'maskable', self::MASKABLE_SIZE);
        if (self::_make($path, $maskablePath, self::MASKABLE_SIZE, self::MASKABLE_FILL)) {
            $size = self::MASKABLE_SIZE . 'x' . self::MASKABLE_SIZE;
            $icons[] = ['src' => '/' . $maskablePath, 'sizes' => $size, 'type' => 'image/png', 'purpose' => 'maskable'];
        }

        // An image GD cannot read: the coat of arms as it is.
        return $icons !== [] ? $icons : [['src' => '/' . $path, 'sizes' => 'any', 'type' => (string)(@getimagesize(self::_file($path))['mime'] ?? 'image/png')]];
    }

/**
 * Path of an icon made from a coat of arms.
 *
 * @param string $path Path of the coat of arms, relative to public/.
 * @param string $kind 'app' or 'maskable'.
 * @param int $size Side (px).
 * @return string Path relative to public/.
 */
    public static function iconPath(string $path, string $kind, int $size): string {
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $base = $extension === '' ? $path : substr($path, 0, -strlen($extension) - 1);

        return $base . '-' . $kind . '-' . $size . '.png';
    }

/**
 * Makes one square icon, unless it exists: the coat of arms centred on white,
 * scaled to take a part of the side.
 *
 * @param string $source Path of the coat of arms, relative to public/.
 * @param string $target Path of the icon, relative to public/.
 * @param int $size Side (px).
 * @param float $fill Part of the side taken by the coat of arms.
 * @return bool Whether the icon exists.
 */
    private static function _make(string $source, string $target, int $size, float $fill): bool {
        $targetFile = self::_file($target);
        if (is_file($targetFile)) {
            return true;
        }
        $image = @imagecreatefromstring((string)file_get_contents(self::_file($source)));
        if (!$image instanceof GdImage) {
            return false;
        }
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = ($size * $fill) / max($width, $height);
        $drawnWidth = max(1, (int)round($width * $scale));
        $drawnHeight = max(1, (int)round($height * $scale));

        $icon = imagecreatetruecolor($size, $size);
        imagefill($icon, 0, 0, (int)imagecolorallocate($icon, 255, 255, 255));
        imagealphablending($icon, true);
        imagecopyresampled(
            $icon,
            $image,
            intdiv($size - $drawnWidth, 2),
            intdiv($size - $drawnHeight, 2),
            0,
            0,
            $drawnWidth,
            $drawnHeight,
            $width,
            $height
        );

        // Written aside and renamed: a request at the same time never reads half an icon.
        $temporary = $targetFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (!imagepng($icon, $temporary, 8)) {
            return false;
        }

        return rename($temporary, $targetFile);
    }

/**
 * Absolute path of a public file.
 *
 * @param string $path Path relative to public/.
 * @return string
 */
    private static function _file(string $path): string {
        return FileStorage::publicDir() . str_replace('/', DS, $path);
    }

}
