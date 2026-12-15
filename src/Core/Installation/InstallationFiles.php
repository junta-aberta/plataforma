<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Installation;

use App\Core\Files\FileStorage;
use InvalidArgumentException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * Files common to every freguesia of the installation, which never go into the
 * repository (a third-party mark, such as the logo of the Espaço Cidadão
 * network): a module registers the key in its bootstrap, the operator of the
 * installation sets the file once with the installation_file command, and the
 * pages ask for its address. Without the file, url() is null and the page goes
 * without it.
 *
 * The bytes are in the public store under tenants/installation/ (beside the
 * folders of the freguesias, which the deploy keeps, the PHP pool can write
 * and the nightly backup copies; a new name for each
 * file, so no cache keeps the old one), the record in the global table
 * installation_files.
 */
final class InstallationFiles {

/**
 * Image types accepted (detected from the contents) => extension. Never SVG,
 * which would run scripts on the sites of the freguesias.
 *
 * @var array<string, string>
 */
    public const TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

/**
 * Largest file accepted, in bytes.
 *
 * @var int
 */
    public const MAX_BYTES = 2097152;

/**
 * Folder of the public store.
 *
 * @var string
 */
    public const FOLDER = 'tenants/installation';

/**
 * Registered keys => label and description (pt-PT, for the operator).
 *
 * @var array<string, array{label: string, description: string}>
 */
    private static array $registry = [];

/**
 * Registers a file of the installation.
 *
 * @param string $key Key (module.name, e.g. citizen_space.logo).
 * @param string $label Label (pt-PT).
 * @param string $description What it is and where it appears (pt-PT).
 * @return void
 * @throws \InvalidArgumentException Invalid key.
 */
    public static function register(string $key, string $label, string $description): void {
        if (!preg_match('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/', $key) || strlen($key) > 60) {
            throw new InvalidArgumentException('Invalid installation file key.');
        }
        self::$registry[$key] = ['label' => $label, 'description' => $description];
    }

/**
 * Registered files.
 *
 * @return array<string, array{label: string, description: string}>
 */
    public static function registered(): array {
        return self::$registry;
    }

/**
 * Whether a key is registered.
 *
 * @param string $key Key.
 * @return bool
 */
    public static function isRegistered(string $key): bool {
        return isset(self::$registry[$key]);
    }

/**
 * Record of a file, if it was set.
 *
 * @param string $key Key.
 * @return \Nata\ORM\Entity|null
 */
    public static function get(string $key): ?Entity {
        return TableRegistry::get('Installation.InstallationFiles')->find()
            ->where(['InstallationFiles.file_key' => $key])
            ->first() ?: null;
    }

/**
 * Address of a file (null if it was not set).
 *
 * @param string $key Key.
 * @return string|null
 */
    public static function url(string $key): ?string {
        $file = self::get($key);

        return $file === null ? null : FileStorage::url((string)$file->path);
    }

/**
 * An image file for an <img>: its address and size (null if it was not set).
 *
 * @param string $key Key.
 * @return array{url: string, width: int, height: int}|null
 */
    public static function image(string $key): ?array {
        $file = self::get($key);

        return $file === null ? null : ['url' => FileStorage::url((string)$file->path), 'width' => (int)$file->width, 'height' => (int)$file->height];
    }

/**
 * Sets (or replaces) a file from a file on disk; the previous one is deleted
 * after the record changes.
 *
 * @param string $key Registered key.
 * @param string $sourcePath File to store.
 * @return \Nata\ORM\Entity The record.
 * @throws \InvalidArgumentException Unknown key, or a file that is not an accepted image.
 * @throws \RuntimeException If it cannot be stored.
 */
    public static function set(string $key, string $sourcePath): Entity {
        if (!self::isRegistered($key)) {
            throw new InvalidArgumentException('Unknown installation file key.');
        }
        if (!is_file($sourcePath) || !is_readable($sourcePath)) {
            throw new InvalidArgumentException('Não encontrei o ficheiro.');
        }
        $bytes = (int)filesize($sourcePath);
        if ($bytes === 0 || $bytes > self::MAX_BYTES) {
            throw new InvalidArgumentException('O ficheiro tem de ter até 2 MB.');
        }
        $size = @getimagesize($sourcePath);
        $mime = is_array($size) ? (string)($size['mime'] ?? '') : '';
        if (!isset(self::TYPES[$mime]) || (int)$size[0] < 1 || (int)$size[1] < 1) {
            throw new InvalidArgumentException('O ficheiro tem de ser uma imagem PNG, JPEG ou WebP (nunca SVG).');
        }
        $contents = (string)file_get_contents($sourcePath);
        $path = sprintf('%s/%s-%s.%s', self::FOLDER, str_replace('.', '-', $key), substr(hash('sha256', $contents), 0, 16), self::TYPES[$mime]);
        FileStorage::putKey($contents, $path, FileStorage::PUBLIC, $mime);

        $table = TableRegistry::get('Installation.InstallationFiles');
        $file = $table->find()->where(['InstallationFiles.file_key' => $key])->first();
        $previous = $file ? (string)$file->path : null;
        $data = ['file_key' => $key, 'path' => $path, 'mime' => $mime, 'width' => (int)$size[0], 'height' => (int)$size[1]];
        $saved = $file ? $table->save($file->set($data)) : $table->save($data);
        if (!$saved) {
            FileStorage::deleteKey($path, FileStorage::PUBLIC);

            throw new RuntimeException('Could not save the installation file.');
        }
        if ($previous !== null && $previous !== $path) {
            FileStorage::deleteKey($previous, FileStorage::PUBLIC);
        }

        return $saved;
    }

/**
 * Removes a file (the record and the bytes).
 *
 * @param string $key Key.
 * @return bool Whether there was one.
 */
    public static function remove(string $key): bool {
        $table = TableRegistry::get('Installation.InstallationFiles');
        $file = $table->find()->where(['InstallationFiles.file_key' => $key])->first();
        if (!$file) {
            return false;
        }
        $table->delete($file);
        FileStorage::deleteKey((string)$file->path, FileStorage::PUBLIC);

        return true;
    }

}
