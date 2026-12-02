<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Files;

use Nata\ORM\Entity;

/**
 * Files sent by a plain multipart form (photos of an issue, attachments of an
 * atestado request), checked before they are stored.
 *
 * The form is not AJAX (Form::allowFiles() and ajax(false)) and the file input
 * is written in the template (`<input type="file" name="<field>[]" multiple>`).
 * The type is detected from the content (finfo), never taken from the name or
 * from what the browser says. Nothing is stored until store() is called, after
 * the rest of the form is valid.
 */
class Uploads {

/**
 * Photos: JPEG, PNG and WebP.
 *
 * @var array<string, string>
 */
    public const IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/**
 * Documents: the photos plus PDF.
 *
 * @var array<string, string>
 */
    public const DOCUMENTS = self::IMAGES + ['application/pdf' => 'pdf'];

/**
 * Files accepted from the request.
 *
 * @var array<int, array{path: string, name: string, mime: string, extension: string}>
 */
    private array $_files = [];

/**
 * Message of the first problem found (pt-PT), or null.
 *
 * @var string|null
 */
    private ?string $_error = null;

/**
 * Reads and checks the files of a field of $_FILES.
 *
 * @param string $field Name of the file input (without the []).
 * @param array<string, string> $allowedTypes MIME type => extension.
 * @param int $maxFiles Maximum number of files.
 * @param int $maxBytes Maximum size of each file.
 * @param array|null $files $_FILES (tests), or null for the request's.
 */
    public function __construct(string $field, array $allowedTypes, int $maxFiles, int $maxBytes, ?array $files = null) {
        $files = $files ?? $_FILES;
        $entry = $files[$field] ?? null;
        if (!is_array($entry) || !isset($entry['error'])) {
            return;
        }
        $names = (array)$entry['name'];
        $paths = (array)$entry['tmp_name'];
        $errors = (array)$entry['error'];
        $sizes = (array)$entry['size'];

        foreach (array_keys($errors) as $index) {
            $error = (int)$errors[$index];
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if (count($this->_files) >= $maxFiles) {
                $this->_error = sprintf('Pode enviar no máximo %d ficheiros.', $maxFiles);

                return;
            }
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || (int)$sizes[$index] > $maxBytes) {
                $this->_error = sprintf('Cada ficheiro pode ter no máximo %d MB.', intdiv($maxBytes, 1024 * 1024));

                return;
            }
            $path = (string)$paths[$index];
            if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($path)) {
                $this->_error = 'Um dos ficheiros não chegou completo. Tente enviá-lo de novo.';

                return;
            }
            $mime = (string)(finfo_file(finfo_open(FILEINFO_MIME_TYPE), $path) ?: '');
            if (!isset($allowedTypes[$mime])) {
                $this->_error = sprintf('Só são aceites ficheiros %s.', self::typeList($allowedTypes));

                return;
            }
            $this->_files[] = ['path' => $path, 'name' => (string)$names[$index], 'mime' => $mime, 'extension' => $allowedTypes[$mime]];
        }
    }

/**
 * Message of the problem (pt-PT), or null when every file is acceptable.
 *
 * @return string|null
 */
    public function error(): ?string {
        return $this->_error;
    }

/**
 * Number of accepted files.
 *
 * @return int
 */
    public function count(): int {
        return count($this->_files);
    }

/**
 * Stores the accepted files as private files of the current tenant.
 *
 * @param string $category File category (decides the FilePolicy).
 * @return array<int, \Nata\ORM\Entity> Records in files.
 */
    public function store(string $category): array {
        $stored = [];
        foreach ($this->_files as $file) {
            $stored[] = FileStorage::storePrivate($file['path'], $file['name'], $category, $file['mime']);
        }

        return $stored;
    }

/**
 * Stores the accepted files as public files of the current tenant (e.g. the
 * coat of arms): served straight from public/tenants/, so only for files
 * anyone may see and never for a type that a browser runs (SVG, HTML). The
 * extension on disk is the one of the detected type, never the sent name's.
 *
 * @param string $category File category.
 * @return array<int, \Nata\ORM\Entity> Records in files (path relative to public/).
 */
    public function storePublic(string $category): array {
        $stored = [];
        foreach ($this->_files as $file) {
            $stored[] = FileStorage::storePublic($file['path'], pathinfo($file['name'], PATHINFO_FILENAME) . '.' . $file['extension'], $category, $file['mime']);
        }

        return $stored;
    }

/**
 * The accepted types for a message or a label: "JPEG, PNG, WebP ou PDF".
 *
 * @param array<string, string> $allowedTypes MIME type => extension.
 * @return string
 */
    public static function typeList(array $allowedTypes): string {
        $names = array_map(fn (string $extension) => $extension === 'webp' ? 'WebP' : strtoupper($extension), array_values($allowedTypes));
        $last = array_pop($names);

        return $names === [] ? (string)$last : implode(', ', $names) . ' ou ' . $last;
    }

/**
 * The accept attribute of the file input: ".jpg,.png,...,image/jpeg,...".
 *
 * @param array<string, string> $allowedTypes MIME type => extension.
 * @return string
 */
    public static function acceptAttribute(array $allowedTypes): string {
        $extensions = array_map(fn (string $extension) => '.' . $extension, array_values($allowedTypes));
        if (in_array('.jpg', $extensions, true)) {
            $extensions[] = '.jpeg';
        }

        return implode(',', array_merge($extensions, array_keys($allowedTypes)));
    }

/**
 * Whether a stored file is an image (shown inline in the management area).
 *
 * @param \Nata\ORM\Entity $file Record in files.
 * @return bool
 */
    public static function isImage(Entity $file): bool {
        return isset(self::IMAGES[(string)$file->mime]);
    }

}
