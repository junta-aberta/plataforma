<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Files;

use App\Core\Tenancy\TenantContext;
use FilesystemIterator;
use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\FilesystemManager\FileStorage as NataFileStorage;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Stores the files of each tenant.
 *
 * - Private (attachments, atestado PDFs, issue photos): outside the public
 *   folder, in storage/tenants/{tenant_id}/{category}/{uuid}. They are only
 *   served by the Files controller, which checks the tenant and the permission.
 * - Public (coat of arms, news images): public/tenants/{tenant_id}/{category}/{uuid}.{ext}
 *   (the stored path, relative to public/, is also the URL).
 * Names on disk are random UUIDs, never sequential nor the original name.
 */
class FileStorage {

/**
 * Prefix of the NataPHP store of the images uploaded inside a text, followed
 * by the tenant's id (see configureTextImagesStore()): a URL signed for one
 * tenant's store does not write in another's.
 *
 * @var string
 */
    public const TEXT_IMAGES_STORE = 'text_images_';

/**
 * Prefix of the NataPHP store of the files sent by the upload fields of the
 * forms, followed by the tenant's id (see configureUploadsStore()). Private:
 * the browser puts each file in storage/tenants/{tenant_id}/uploads/tmp/ and
 * App\Core\Files\Uploads stores it as a file of the tenant when the form is saved.
 *
 * @var string
 */
    public const UPLOADS_STORE = 'uploads_';

/**
 * Stores a private file of the current tenant.
 *
 * @param string $sourcePath Path of the file to store (upload or temporary file).
 * @param string $originalName Name given by whoever sent it (only for downloading).
 * @param string $category Category (decides the access policy).
 * @param string|null $mime MIME type (detected if null).
 * @return \Nata\ORM\Entity Record in files.
 * @throws \InvalidArgumentException Invalid category or missing source file.
 * @throws \RuntimeException If the copy fails.
 */
    public static function storePrivate(string $sourcePath, string $originalName, string $category, ?string $mime = null): Entity {
        return self::_store($sourcePath, $originalName, $category, $mime, false);
    }

/**
 * Stores a public file of the current tenant.
 *
 * @param string $sourcePath Path of the file to store.
 * @param string $originalName Original name (gives the extension).
 * @param string $category Category (e.g. 'coat_of_arms', 'news').
 * @param string|null $mime MIME type (detected if null).
 * @return \Nata\ORM\Entity Record in files; path is relative to public/.
 * @throws \InvalidArgumentException Invalid category or missing source file.
 * @throws \RuntimeException If the copy fails.
 */
    public static function storePublic(string $sourcePath, string $originalName, string $category, ?string $mime = null): Entity {
        return self::_store($sourcePath, $originalName, $category, $mime, true);
    }

/**
 * Absolute path of a stored file.
 *
 * @param \Nata\ORM\Entity $file Record in files.
 * @return string
 */
    public static function absolutePath(Entity $file): string {
        $baseDir = $file->is_public ? self::publicDir() : self::privateDir();

        return $baseDir . str_replace('/', DS, (string)$file->path);
    }

/**
 * Deletes a stored file of the current tenant: the record, then the file on
 * disk. Whoever refers to it (e.g. issue_photos) must be deleted first.
 *
 * @param \Nata\ORM\Entity $file Record in files.
 * @return void
 */
    public static function delete(Entity $file): void {
        $path = self::absolutePath($file);
        TableRegistry::get('Files.Files')->deleteAll(['id' => (int)$file->id]);
        if (is_file($path)) {
            unlink($path);
        }
    }

/**
 * Deletes a public file of the current tenant by its path (as stored in a
 * column such as news_items.image_path), if it exists.
 *
 * @param string|null $path Path relative to public/ ('' or null: nothing).
 * @return void
 */
    public static function deletePublic(?string $path): void {
        if ((string)$path === '') {
            return;
        }
        $file = TableRegistry::get('Files.Files')->find()->where(['Files.path' => (string)$path, 'Files.is_public' => 1])->first();
        if ($file !== null) {
            self::delete($file);
        }
    }

/**
 * Folder of the private files (outside public/).
 *
 * @return string With a trailing separator.
 */
    public static function privateDir(): string {
        return rtrim((string)Configure::read('Files.privateDir'), '/\\') . DS;
    }

/**
 * Public folder (public/): the paths of public files are relative to it.
 *
 * @return string With a trailing separator.
 */
    public static function publicDir(): string {
        return rtrim((string)Configure::read('Files.publicDir'), '/\\') . DS;
    }

/**
 * Points the NataPHP store of the images uploaded inside a text (the image
 * button of the editor element) to the tenant's public folder:
 * public/tenants/{tenant_id}/uploads/…, served as /tenants/{tenant_id}/uploads/….
 * Called for every request of a freguesia (ResolveTenant), so that the upload
 * endpoints and the form write in the tenant of the host.
 *
 * @param int $tenantId Tenant.
 * @return void
 */
    public static function configureTextImagesStore(int $tenantId): void {
        $config = [
            'adapter' => 'Local',
            'root' => self::publicDir() . 'tenants' . DS . $tenantId,
            'endpoint' => '/tenants/' . $tenantId,
        ];
        $store = self::TEXT_IMAGES_STORE . $tenantId;
        Configure::write('Filesystem.storage.stores.' . $store, $config);
        // NataPHP reads Filesystem.storage once: set it there too when it was read already.
        NataFileStorage::config('stores');
        NataFileStorage::config('stores.' . $store, $config);
    }

/**
 * Points the NataPHP store of the upload fields to the tenant's private
 * folder (storage/tenants/{tenant_id}/; the browser writes in uploads/tmp/,
 * through the signed URLs of the upload endpoints). Never served: the files
 * are only read by App\Core\Files\Uploads. Called for every request of a
 * freguesia (ResolveTenant), as configureTextImagesStore().
 *
 * @param int $tenantId Tenant.
 * @return void
 */
    public static function configureUploadsStore(int $tenantId): void {
        $config = [
            'adapter' => 'Local',
            'root' => self::privateDir() . $tenantId,
        ];
        $store = self::UPLOADS_STORE . $tenantId;
        Configure::write('Filesystem.storage.stores.' . $store, $config);
        NataFileStorage::config('stores');
        NataFileStorage::config('stores.' . $store, $config);
    }

/**
 * Name of the NataPHP store of the upload fields of the current tenant.
 *
 * @return string
 */
    public static function uploadsStore(): string {
        return self::UPLOADS_STORE . TenantContext::id();
    }

/**
 * Absolute path of a file sent by an upload field, from the path the element
 * posts (uploads/tmp/…), or null when the path is not a temporary upload of
 * the current tenant.
 *
 * @param string $path Path in the uploads store.
 * @return string|null
 */
    public static function uploadedPath(string $path): ?string {
        if (!TenantContext::isSet() || !preg_match('#^uploads/tmp/[a-z0-9.+-]+/[a-f0-9]{5}/[a-f0-9]{64}\.[a-z0-9]{1,16}$#', $path)) {
            return null;
        }

        return self::privateDir() . TenantContext::id() . DS . str_replace('/', DS, $path);
    }

/**
 * Deletes the files of the upload fields of the current tenant that were
 * never saved with a form (uploads/tmp/, older than the given age), and the
 * folders left empty. A saved file was already taken out of uploads/tmp/.
 *
 * @param int $olderThanSeconds Age (from the last change of the file).
 * @return int Files deleted.
 * @throws \RuntimeException Without a tenant.
 */
    public static function purgeUploads(int $olderThanSeconds): int {
        if (!TenantContext::isSet()) {
            throw new RuntimeException('purgeUploads() needs a tenant.');
        }
        $root = self::privateDir() . TenantContext::id() . DS . 'uploads' . DS . 'tmp';
        if (!is_dir($root)) {
            return 0;
        }
        $before = time() - max(0, $olderThanSeconds);
        $deleted = 0;
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) {
            if ($item->isDir()) {
                // Only empties: rmdir refuses a folder with files.
                @rmdir($item->getPathname());
            } elseif ($item->getMTime() < $before && @unlink($item->getPathname())) {
                $deleted++;
            }
        }

        return $deleted;
    }

/**
 * Name of the NataPHP store of the images uploaded inside a text of the
 * current tenant (the 'store' of the editor element's 'image' rules).
 *
 * @return string
 */
    public static function textImagesStore(): string {
        return self::TEXT_IMAGES_STORE . TenantContext::id();
    }

/**
 * Whether a src is a public image of the current tenant (public/tenants/{id}/:
 * the images of the contents and those uploaded inside a text), and not a
 * temporary upload.
 *
 * @param string $src Src of an <img>.
 * @return bool
 */
    public static function isTenantPublicImage(string $src): bool {
        if (!TenantContext::isSet() || str_contains($src, '..')) {
            return false;
        }

        return preg_match('#^/tenants/' . TenantContext::id() . '/(?!uploads/tmp/)[A-Za-z0-9/_-]+\.(jpe?g|png|webp)$#', $src) === 1;
    }

/**
 * Random UUID v4.
 *
 * @return string
 */
    public static function uuid(): string {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));
    }

/**
 * Copies the file to the tenant's folder and creates the record.
 *
 * @param string $sourcePath Path of the file to store.
 * @param string $originalName Original name.
 * @param string $category Category.
 * @param string|null $mime MIME type.
 * @param bool $isPublic Whether it goes to the public folder.
 * @return \Nata\ORM\Entity
 * @throws \InvalidArgumentException Invalid category or missing source file.
 * @throws \RuntimeException If the copy fails.
 */
    private static function _store(string $sourcePath, string $originalName, string $category, ?string $mime, bool $isPublic): Entity {
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,40}$/', $category)) {
            throw new InvalidArgumentException('Invalid file category.');
        }
        if (!is_file($sourcePath)) {
            throw new InvalidArgumentException('Source file does not exist.');
        }

        $tenantId = TenantContext::id();
        $uuid = self::uuid();
        $nameOnDisk = $uuid;
        if ($isPublic) {
            $extension = strtolower((string)pathinfo($originalName, PATHINFO_EXTENSION));
            if (preg_match('/^[a-z0-9]{1,8}$/', $extension)) {
                $nameOnDisk .= '.' . $extension;
            }
        }
        // Public: relative to public/ (it is also the URL). Private: relative to storage/tenants/.
        $relativePath = ($isPublic ? 'tenants/' : '') . $tenantId . '/' . $category . '/' . $nameOnDisk;

        $destinationPath = ($isPublic ? self::publicDir() : self::privateDir()) . str_replace('/', DS, $relativePath);
        $destinationDir = dirname($destinationPath);
        // 0770, not 0750: under the default ACLs of the install (deploy/fix-permissions.sh) the mode
        // becomes the ACL mask, and 0750 would leave the other user (the PHP pool or the deploy
        // user, e.g. the nightly seed of the demonstration) unable to delete or add files here.
        if (!is_dir($destinationDir) && !mkdir($destinationDir, 0770, true) && !is_dir($destinationDir)) {
            throw new RuntimeException('Could not create the file folder.');
        }

        $copied = is_uploaded_file($sourcePath) ? move_uploaded_file($sourcePath, $destinationPath) : copy($sourcePath, $destinationPath);
        if (!$copied) {
            throw new RuntimeException('Could not store the file.');
        }

        return TableRegistry::get('Files.Files')->save([
            'uuid' => $uuid,
            'category' => $category,
            'original_name' => mb_substr(basename($originalName), 0, 255),
            'mime' => $mime ?? (mime_content_type($destinationPath) ?: 'application/octet-stream'),
            'size' => (int)filesize($destinationPath),
            'is_public' => $isPublic ? 1 : 0,
            'path' => $relativePath,
        ]);
    }

}
