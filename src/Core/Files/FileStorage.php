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
use LogicException;
use Nata\Core\Configure;
use Nata\FilesystemManager\FileStorage as NataFileStorage;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Stores the files of each tenant, as in the author's other projects
 * (marcarte): a row in `files` says in which store the bytes are (`store`)
 * and under which key (`path`), with the original name, the sha256, the size
 * of an image, free metadata and the record the file belongs to
 * (`attached_to_*`). Everything goes through the NataPHP stores, so the bytes
 * can be on the local disk or in an object storage (S3, R2, ...): only the
 * configuration changes (Files.stores, see config/bootstrap.inc.php).
 *
 * - Private (attachments, atestado PDFs, issue photos): store 'private', key
 *   {tenant_id}/{category}/{uuid}. Only served by the Files controller, which
 *   checks the tenant and the permission (and redirects to a signed URL that
 *   expires when the store is not the local disk).
 * - Public (coat of arms, content images): store 'public', key
 *   tenants/{tenant_id}/{category}/{uuid}.{ext}; its address is url().
 * Names are random UUIDs, never sequential nor the original name.
 */
class FileStorage {

/**
 * Store of the private files (a value of files.store).
 *
 * @var string
 */
    public const PRIVATE = 'private';

/**
 * Store of the public files (a value of files.store).
 *
 * @var string
 */
    public const PUBLIC = 'public';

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
 * Local copies of files of a remote store made by localPath(), deleted at
 * the end of the request.
 *
 * @var array<int, string>
 */
    private static array $_localCopies = [];

/**
 * Stores a private file of the current tenant.
 *
 * @param string $sourcePath Path of the file to store (upload or temporary file).
 * @param string $originalName Name given by whoever sent it (only for downloading).
 * @param string $category Category (decides the access policy).
 * @param string|null $mime MIME type (detected if null).
 * @param array $options See _store(): attachedTo, association, metadata, ownerId, featured, position, description.
 * @return \Nata\ORM\Entity Record in files.
 * @throws \InvalidArgumentException Invalid category or missing source file.
 * @throws \RuntimeException If the store refuses the file.
 */
    public static function storePrivate(string $sourcePath, string $originalName, string $category, ?string $mime = null, array $options = []): Entity {
        return self::_store($sourcePath, $originalName, $category, $mime, self::PRIVATE, $options);
    }

/**
 * Stores a public file of the current tenant.
 *
 * @param string $sourcePath Path of the file to store.
 * @param string $originalName Original name (gives the extension).
 * @param string $category Category (e.g. 'coat_of_arms', 'news').
 * @param string|null $mime MIME type (detected if null).
 * @param array $options See _store(): attachedTo, association, metadata, ownerId, featured, position, description.
 * @return \Nata\ORM\Entity Record in files; its address is url($file->path).
 * @throws \InvalidArgumentException Invalid category or missing source file.
 * @throws \RuntimeException If the store refuses the file.
 */
    public static function storePublic(string $sourcePath, string $originalName, string $category, ?string $mime = null, array $options = []): Entity {
        return self::_store($sourcePath, $originalName, $category, $mime, self::PUBLIC, $options);
    }

/**
 * Address of a public file (or of a key of the public store, such as a copy
 * in another width): /tenants/… on the local disk, the bucket's public host
 * (or the URL the adapter gives) on an object storage.
 *
 * @param string|null $path Key in the public store ('' or null: '').
 * @return string
 */
    public static function url(?string $path): string {
        $path = ltrim((string)$path, '/');
        if ($path === '') {
            return '';
        }
        $config = self::storeConfig(self::PUBLIC);
        if (($config['adapter'] ?? 'Local') === 'Local') {
            return '/' . $path;
        }
        if (!empty($config['host'])) {
            return rtrim((string)$config['host'], '/') . '/' . $path;
        }

        return (string)NataFileStorage::url($path, self::nataStore(self::PUBLIC));
    }

/**
 * Absolute address of a public file, for what leaves the site (the RSS feed,
 * og:image, emails): url() when it is already absolute (an object storage),
 * else the site's address before it.
 *
 * @param string|null $path Key in the public store ('' or null: '').
 * @param string $base Address of the site, without the final slash (https://dominio).
 * @return string
 */
    public static function absoluteUrl(?string $path, string $base): string {
        $url = self::url($path);
        if ($url === '' || preg_match('#^https?://#', $url)) {
            return $url;
        }

        return rtrim($base, '/') . $url;
    }

/**
 * Record of a public file of the current tenant by its key.
 *
 * @param string $path Key in the public store.
 * @return \Nata\ORM\Entity|null
 */
    public static function publicFile(string $path): ?Entity {
        if ($path === '') {
            return null;
        }

        return TableRegistry::get('Files.Files')->find()->where(['Files.path' => $path, 'Files.store' => self::PUBLIC])->first() ?: null;
    }

/**
 * Whether the store of a file is the local disk.
 *
 * @param string $store Store (self::PUBLIC or self::PRIVATE).
 * @return bool
 */
    public static function isLocal(string $store): bool {
        return (self::storeConfig($store)['adapter'] ?? 'Local') === 'Local';
    }

/**
 * Signed address of a private file in an object storage, valid for a few
 * minutes (Files.signedUrlExpires), that downloads it with its original name.
 * Null on the local disk (the Files controller sends the bytes itself).
 *
 * @param \Nata\ORM\Entity $file Record in files.
 * @param bool $download Whether the browser saves it instead of showing it.
 * @return string|null
 */
    public static function signedUrl(Entity $file, bool $download): ?string {
        if (self::isLocal((string)$file->store)) {
            return null;
        }

        return NataFileStorage::get((string)$file->path, self::nataStore((string)$file->store), [
            'expires' => (string)(Configure::read('Files.signedUrlExpires') ?: '+5 minutes'),
            'name' => (string)$file->name,
            'download' => $download,
        ]) ?: null;
    }

/**
 * Contents of a stored file.
 *
 * @param \Nata\ORM\Entity $file Record in files.
 * @return string|null Null when the bytes are missing.
 */
    public static function read(Entity $file): ?string {
        return self::readKey((string)$file->path, (string)$file->store);
    }

/**
 * Contents of a key of a store (a file, or a copy in another width).
 *
 * @param string $path Key.
 * @param string $store Store (self::PUBLIC or self::PRIVATE).
 * @return string|null Null when it does not exist.
 */
    public static function readKey(string $path, string $store): ?string {
        if ($path === '') {
            return null;
        }

        return NataFileStorage::read($path, self::nataStore($store));
    }

/**
 * A path on the local disk with the contents of a key, for what needs a file
 * (GD, getimagesize, dompdf): the file itself on the local disk, or a
 * temporary copy (deleted at the end of the request) for an object storage.
 *
 * @param string $path Key.
 * @param string $store Store (self::PUBLIC or self::PRIVATE).
 * @return string|null Null when it does not exist.
 */
    public static function localPath(string $path, string $store): ?string {
        if ($path === '') {
            return null;
        }
        if (self::isLocal($store)) {
            $fullPath = NataFileStorage::get($path, self::nataStore($store));

            return is_string($fullPath) && is_file($fullPath) ? $fullPath : null;
        }
        $contents = self::readKey($path, $store);
        if ($contents === null) {
            return null;
        }
        $copy = tempnam(sys_get_temp_dir(), 'ja-file-');
        file_put_contents($copy, $contents);
        if (self::$_localCopies === []) {
            register_shutdown_function([self::class, 'releaseLocalCopies']);
        }
        self::$_localCopies[] = $copy;

        return $copy;
    }

/**
 * Deletes the temporary copies made by localPath().
 *
 * @return void
 */
    public static function releaseLocalCopies(): void {
        foreach (self::$_localCopies as $copy) {
            if (is_file($copy)) {
                @unlink($copy);
            }
        }
        self::$_localCopies = [];
    }

/**
 * Absolute path of a file on the local disk (only for a local store: the
 * tests and the commands that work on the local folders).
 *
 * @param \Nata\ORM\Entity $file Record in files.
 * @return string
 * @throws \LogicException When the store is not the local disk.
 */
    public static function absolutePath(Entity $file): string {
        if (!self::isLocal((string)$file->store)) {
            throw new LogicException('The file is not on the local disk.');
        }
        $baseDir = $file->store === self::PUBLIC ? self::publicDir() : self::privateDir();

        return $baseDir . str_replace('/', DS, (string)$file->path);
    }

/**
 * Writes contents under a key of a store, replacing what is there (the copies
 * of an image in other widths, the app icons).
 *
 * @param string $contents Contents.
 * @param string $path Key.
 * @param string $store Store (self::PUBLIC or self::PRIVATE).
 * @param string|null $mime MIME type (detected if null).
 * @return void
 * @throws \RuntimeException If the store refuses it.
 */
    public static function putKey(string $contents, string $path, string $store, ?string $mime = null): void {
        if (self::isLocal($store)) {
            // 0770, as NataPHP would make the folders 0775: under the default ACLs of the install
            // (deploy/fix-permissions.sh) the mode becomes the ACL mask, and the private files must
            // not be readable by the other users of the server.
            $folder = dirname(rtrim((string)self::storeConfig($store)['root'], '/\\') . DS . str_replace('/', DS, ltrim($path, '/')));
            if (!is_dir($folder) && !mkdir($folder, 0770, true) && !is_dir($folder)) {
                throw new RuntimeException('Could not create the file folder.');
            }
        }
        $result = NataFileStorage::put($contents, self::nataStore($store), $path, [
            'existingFileStrategy' => 'overwrite',
            'mimeFallback' => $mime ?? 'application/octet-stream',
            'visibility' => $store === self::PUBLIC ? 'public' : 'private',
        ]);
        if ($result === false || $result === null) {
            throw new RuntimeException('Could not store the file: ' . (string)NataFileStorage::getLastError());
        }
    }

/**
 * Whether a key exists in a store.
 *
 * @param string $path Key.
 * @param string $store Store (self::PUBLIC or self::PRIVATE).
 * @return bool
 */
    public static function exists(string $path, string $store): bool {
        return $path !== '' && NataFileStorage::exists($path, self::nataStore($store));
    }

/**
 * Deletes a key of a store (a copy in another width, an app icon), if it exists.
 *
 * @param string $path Key.
 * @param string $store Store (self::PUBLIC or self::PRIVATE).
 * @return void
 */
    public static function deleteKey(string $path, string $store): void {
        if ($path !== '' && NataFileStorage::exists($path, self::nataStore($store))) {
            NataFileStorage::delete($path, self::nataStore($store));
        }
    }

/**
 * Deletes a stored file of the current tenant: the record, then the bytes,
 * unless another record still has the same store and key. Whoever refers to
 * it (e.g. issue_photos) must be deleted first.
 *
 * @param \Nata\ORM\Entity $file Record in files.
 * @return void
 */
    public static function delete(Entity $file): void {
        $files = TableRegistry::get('Files.Files');
        $files->deleteAll(['id' => (int)$file->id]);
        $shared = $files->find()->where(['Files.store' => (string)$file->store, 'Files.path' => (string)$file->path])->count() > 0;
        if (!$shared) {
            self::deleteKey((string)$file->path, (string)$file->store);
        }
    }

/**
 * Deletes a public file of the current tenant by its key (as stored in a
 * column such as tenants.coat_of_arms_path), if it exists.
 *
 * @param string|null $path Key in the public store ('' or null: nothing).
 * @return void
 */
    public static function deletePublic(?string $path): void {
        if ((string)$path === '') {
            return;
        }
        $file = self::publicFile((string)$path);
        if ($file !== null) {
            self::delete($file);
        }
    }

/**
 * Configuration of the NataPHP adapter of a store: Files.stores.<store> when
 * the installation sets one (an object storage), else the local disk
 * (Files.publicDir or Files.privateDir, read on every call: the tests change them).
 *
 * @param string $store Store (self::PUBLIC or self::PRIVATE).
 * @return array
 * @throws \InvalidArgumentException Unknown store.
 */
    public static function storeConfig(string $store): array {
        if ($store !== self::PUBLIC && $store !== self::PRIVATE) {
            throw new InvalidArgumentException('Unknown file store.');
        }
        $configured = Configure::read('Files.stores.' . $store);
        if (is_array($configured) && $configured !== []) {
            return $configured;
        }

        return [
            'adapter' => 'Local',
            'root' => rtrim($store === self::PUBLIC ? self::publicDir() : self::privateDir(), '/\\'),
        ];
    }

/**
 * Name of the NataPHP store of a store: the same name (`public`, `private`,
 * the value of files.store, as the upload fields post it), configured from
 * storeConfig() when it is not yet (NataPHP keeps each adapter it makes: the
 * folders are set before the first file is read or written).
 *
 * @param string $store Store (self::PUBLIC or self::PRIVATE).
 * @return string
 */
    public static function nataStore(string $store): string {
        $config = self::storeConfig($store);
        $name = $store;
        if (NataFileStorage::config('stores.' . $name) !== $config) {
            Configure::write('Filesystem.storage.stores.' . $name, $config);
            NataFileStorage::config('stores');
            NataFileStorage::config('stores.' . $name, $config);
        }

        return $name;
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
 * Puts the file in the tenant's part of a store and creates the record.
 *
 * Options:
 * - attachedTo: the record the file belongs to (an entity: its table and id
 *   go to attached_to_model and attached_to_id).
 * - association: the name of the file for that record ('Cover', 'Photos').
 * - metadata: free data (array), such as the description of a photo.
 * - ownerId: the account that sent it (owner_model 'Users').
 * - featured: whether it is the featured file of that record (the cover).
 * - position: its order among the files of that record.
 * - description: what it shows (the text alternative of a photo).
 *
 * @param string $sourcePath Path of the file to store.
 * @param string $originalName Original name.
 * @param string $category Category.
 * @param string|null $mime MIME type.
 * @param string $store Store (self::PUBLIC or self::PRIVATE).
 * @param array $options Options above.
 * @return \Nata\ORM\Entity
 * @throws \InvalidArgumentException Invalid category or missing source file.
 * @throws \RuntimeException If the store refuses the file.
 */
    private static function _store(string $sourcePath, string $originalName, string $category, ?string $mime, string $store, array $options): Entity {
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,40}$/', $category)) {
            throw new InvalidArgumentException('Invalid file category.');
        }
        if (!is_file($sourcePath)) {
            throw new InvalidArgumentException('Source file does not exist.');
        }
        $options += ['attachedTo' => null, 'association' => null, 'metadata' => null, 'ownerId' => null, 'featured' => false, 'position' => 0, 'description' => null];

        $tenantId = TenantContext::id();
        $uuid = self::uuid();
        $nameInStore = $uuid;
        if ($store === self::PUBLIC) {
            $extension = strtolower((string)pathinfo($originalName, PATHINFO_EXTENSION));
            if (preg_match('/^[a-z0-9]{1,8}$/', $extension)) {
                $nameInStore .= '.' . $extension;
            }
        }
        // Public: the key is relative to public/ on the local disk (tenants/…), also its URL path.
        $path = ($store === self::PUBLIC ? 'tenants/' : '') . $tenantId . '/' . $category . '/' . $nameInStore;

        $mime = $mime ?? (mime_content_type($sourcePath) ?: 'application/octet-stream');
        $size = @getimagesize($sourcePath);
        $contents = (string)file_get_contents($sourcePath);
        self::putKey($contents, $path, $store, $mime);

        $attachedTo = $options['attachedTo'];

        return TableRegistry::get('Files.Files')->save([
            'uuid' => $uuid,
            'store' => $store,
            'category' => $category,
            'name' => mb_substr(basename($originalName), 0, 255),
            'mime' => $mime,
            'size' => strlen($contents),
            'width' => $size !== false && !empty($size[0]) ? (int)$size[0] : null,
            'height' => $size !== false && !empty($size[1]) ? (int)$size[1] : null,
            'path' => $path,
            'hash' => hash('sha256', $contents),
            'metadata' => $options['metadata'],
            'owner_model' => $options['ownerId'] !== null ? 'Users' : null,
            'owner_id' => $options['ownerId'] !== null ? (int)$options['ownerId'] : null,
            'attached_to_model' => $attachedTo instanceof Entity ? $attachedTo->source() : null,
            'attached_to_association' => $attachedTo instanceof Entity ? $options['association'] : null,
            'attached_to_id' => $attachedTo instanceof Entity ? (int)$attachedTo->id : null,
            'featured' => $options['featured'] ? 1 : 0,
            'position' => max(0, (int)$options['position']),
            'description' => trim((string)$options['description']) !== '' ? mb_substr(trim((string)$options['description']), 0, 255) : null,
        ]);
    }

}
