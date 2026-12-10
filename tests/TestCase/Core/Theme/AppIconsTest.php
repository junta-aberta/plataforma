<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Theme;

use App\Core\Files\FileStorage;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Theme\AppIcons;
use PHPUnit\Framework\TestCase;

/**
 * Icons of the installable app: the coat of arms centred on a white square,
 * smaller in the maskable icon; the SVG as it is; the platform's symbol
 * without a coat of arms.
 */
class AppIconsTest extends TestCase {

/**
 * Folder of the test's files, relative to public/.
 *
 * @var string
 */
    private string $_folder;

/**
 * A folder of its own for the test's coat of arms.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_folder = 'tenants/app-icons-' . bin2hex(random_bytes(4)) . '/coat_of_arms';
        mkdir(FileStorage::publicDir() . str_replace('/', DS, $this->_folder), 0770, true);
    }

/**
 * Deletes the test's files.
 *
 * @return void
 */
    protected function tearDown(): void {
        $folder = FileStorage::publicDir() . str_replace('/', DS, $this->_folder);
        foreach (glob($folder . DS . '*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($folder);
        rmdir(dirname($folder));
        parent::tearDown();
    }

/**
 * A tall raster coat of arms gives two square icons and a maskable one, made
 * once, with the coat of arms in the middle on white.
 *
 * @return void
 */
    public function testRasterCoatOfArms(): void {
        $path = $this->_folder . '/brasao.png';
        $file = FileStorage::publicDir() . str_replace('/', DS, $path);
        $coat = imagecreatetruecolor(70, 80);
        imagesavealpha($coat, true);
        imagefill($coat, 0, 0, (int)imagecolorallocatealpha($coat, 0, 0, 0, 127));
        imagefilledrectangle($coat, 0, 0, 69, 79, (int)imagecolorallocate($coat, 200, 0, 0));
        imagepng($coat, $file);

        $icons = AppIcons::forTenant(new Tenant(['coat_of_arms_path' => $path]));

        $this->assertSame([
            ['src' => '/' . $this->_folder . '/brasao-app-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/' . $this->_folder . '/brasao-app-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/' . $this->_folder . '/brasao-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ], $icons);

        $normal = imagecreatefrompng(FileStorage::publicDir() . str_replace('/', DS, AppIcons::iconPath($path, 'app', 512)));
        $this->assertSame([512, 512], [imagesx($normal), imagesy($normal)]);
        $this->assertSame([255, 255, 255], self::_rgb($normal, 2, 2));
        $this->assertSame([200, 0, 0], self::_rgb($normal, 256, 256));
        // 84% of the side for the taller side: 430 px of 512, from y = 41.
        $this->assertSame([200, 0, 0], self::_rgb($normal, 256, 45));
        $this->assertSame([255, 255, 255], self::_rgb($normal, 256, 35));

        $maskable = imagecreatefrompng(FileStorage::publicDir() . str_replace('/', DS, AppIcons::iconPath($path, 'maskable', 512)));
        // 60%: 307 px, from y = 102; outside it, white.
        $this->assertSame([255, 255, 255], self::_rgb($maskable, 256, 95));
        $this->assertSame([200, 0, 0], self::_rgb($maskable, 256, 110));

        // Made once: the second call keeps the files.
        $made = filemtime(FileStorage::publicDir() . str_replace('/', DS, AppIcons::iconPath($path, 'app', 192)));
        touch(FileStorage::publicDir() . str_replace('/', DS, AppIcons::iconPath($path, 'app', 192)), $made - 100);
        AppIcons::forTenant(new Tenant(['coat_of_arms_path' => $path]));
        $this->assertSame($made - 100, filemtime(FileStorage::publicDir() . str_replace('/', DS, AppIcons::iconPath($path, 'app', 192))));
    }

/**
 * An SVG coat of arms goes as it is; without a coat of arms (or with a file
 * that is missing), the platform's symbol.
 *
 * @return void
 */
    public function testSvgAndNoCoatOfArms(): void {
        $path = $this->_folder . '/brasao.svg';
        file_put_contents(FileStorage::publicDir() . str_replace('/', DS, $path), '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"/>');

        $this->assertSame(
            [['src' => '/' . $path, 'sizes' => 'any', 'type' => 'image/svg+xml']],
            AppIcons::forTenant(new Tenant(['coat_of_arms_path' => $path]))
        );
        $this->assertSame(AppIcons::PLATFORM_ICONS, AppIcons::forTenant(new Tenant(['coat_of_arms_path' => null])));
        $this->assertSame(AppIcons::PLATFORM_ICONS, AppIcons::forTenant(new Tenant(['coat_of_arms_path' => $this->_folder . '/missing.png'])));
        foreach (AppIcons::PLATFORM_ICONS as $icon) {
            $this->assertFileExists(ROOT . 'public' . str_replace('/', DS, $icon['src']));
        }
    }

/**
 * Colour of a pixel.
 *
 * @param \GdImage $image Image.
 * @param int $x X.
 * @param int $y Y.
 * @return array{0: int, 1: int, 2: int}
 */
    private static function _rgb(\GdImage $image, int $x, int $y): array {
        $color = imagecolorat($image, $x, $y);

        return [($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF];
    }

}
