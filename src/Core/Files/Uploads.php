<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Files;

use Nata\Form\Element\Upload;
use Nata\Form\Form;
use Nata\ORM\Entity;

/**
 * Files sent with a form (photos of an issue, attachments of a request, the
 * file of a document), checked before they are stored.
 *
 * The field is the NataPHP upload element (App\Form\Traits\UploadFieldTrait):
 * with JavaScript the browser sends each file at once to the tenant's uploads
 * store (FileStorage::uploadsStore(), uploads/tmp/) and the form posts where
 * it is; without JavaScript the same field is a plain `<input type="file"
 * name="<field>[]">` (the form is multipart: allowFiles(true)).
 * fromForm() reads both. The type is detected from the content (finfo), never
 * taken from the name or from what the browser says. Nothing is stored until
 * store() is called, after the rest of the form is valid; a temporary upload
 * is then deleted.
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
 * Files accepted from the request ('temporary': a file of the uploads store,
 * deleted once stored).
 *
 * @var array<int, array{path: string, name: string, mime: string, extension: string, temporary: bool, posted: array}>
 */
    private array $_files = [];

/**
 * Files the record already has that came back in the field (their keys),
 * with what the field posted for each (featured, position, description).
 *
 * @var array<string, array>
 */
    private array $_kept = [];

/**
 * Accepted types (MIME type => extension).
 *
 * @var array<string, string>
 */
    private array $_allowedTypes;

/**
 * Maximum number of files.
 *
 * @var int
 */
    private int $_maxFiles;

/**
 * Maximum size of each file.
 *
 * @var int
 */
    private int $_maxBytes;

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
        $this->_allowedTypes = $allowedTypes;
        $this->_maxFiles = $maxFiles;
        $this->_maxBytes = $maxBytes;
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
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                $this->_error = $this->_tooBigMessage();

                return;
            }
            $path = (string)$paths[$index];
            if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($path)) {
                $this->_error = 'Um dos ficheiros não chegou completo. Tente enviá-lo de novo.';

                return;
            }
            if (!$this->_add($path, (string)$names[$index], (int)$sizes[$index], false)) {
                return;
            }
        }
    }

/**
 * The files of an upload field of a form: those the browser already sent to
 * the uploads store (the element's value, checked by the element when the
 * form was validated) and, without JavaScript, those of the plain file input
 * of the same name.
 *
 * @param \Nata\Form\Form $form Validated form.
 * @param string $field Name of the upload element (and of the plain file input).
 * @param array<string, string> $allowedTypes MIME type => extension.
 * @param int $maxFiles Maximum number of files.
 * @param int $maxBytes Maximum size of each file.
 * @param array|null $files $_FILES (tests), or null for the request's.
 * @param array<int, string> $current Keys of the files the record already has
 *   (the photos of a content): when one comes back in the field it is kept
 *   (kept()), counted in the maximum, and never taken for a new upload.
 * @return self
 */
    public static function fromForm(Form $form, string $field, array $allowedTypes, int $maxFiles, int $maxBytes, ?array $files = null, array $current = []): self {
        $uploads = new self($field, $allowedTypes, $maxFiles, $maxBytes, $files);
        if ($uploads->_error !== null) {
            return $uploads;
        }
        $element = $form->elements()->get($field);
        if (!$element instanceof Upload) {
            return $uploads;
        }
        foreach (self::_postedFiles($element->files()) as $posted) {
            if (in_array((string)($posted['path'] ?? ''), $current, true)) {
                if (count($uploads->_files) + count($uploads->_kept) >= $maxFiles) {
                    $uploads->_error = sprintf('Pode ter no máximo %d ficheiros.', $maxFiles);

                    return $uploads;
                }
                $uploads->_kept[(string)$posted['path']] = $posted;

                continue;
            }
            $path = FileStorage::uploadedPath((string)($posted['path'] ?? ''));
            if ($path === null || (string)($posted['store'] ?? '') !== FileStorage::uploadsStore() || !is_file($path)) {
                $uploads->_error = 'Um dos ficheiros já não está disponível. Escolha-o de novo.';

                return $uploads;
            }
            $name = (string)($posted['name'] ?? $posted['basename'] ?? basename($path));
            if (!$uploads->_add($path, $name, (int)filesize($path), true, $posted)) {
                return $uploads;
            }
        }

        return $uploads;
    }

/**
 * A refused field: no files, only the message.
 *
 * @param string $message Message (pt-PT).
 * @return self
 */
    public static function failed(string $message): self {
        $uploads = new self('', [], 0, 0, []);
        $uploads->_error = $message;

        return $uploads;
    }

/**
 * Files the record already has that came back in the field: key => what the
 * field posted for it (featured, position, description).
 *
 * @return array<string, array>
 */
    public function kept(): array {
        return $this->_kept;
    }

/**
 * The accepted new files, with what the field posted for each (featured,
 * position, description; empty for a file of the plain file input).
 *
 * @return array<int, array{path: string, name: string, mime: string, extension: string, temporary: bool, posted: array}>
 */
    public function accepted(): array {
        return $this->_files;
    }

/**
 * Stores one accepted file as a public file of the current tenant (see
 * storePublic()), with the options of FileStorage::storePublic(), and
 * deletes the temporary upload.
 *
 * @param array $file An entry of accepted().
 * @param string $category File category.
 * @param array $options Options of FileStorage::storePublic().
 * @return \Nata\ORM\Entity Record in files.
 */
    public static function storePublicFile(array $file, string $category, array $options = []): Entity {
        $stored = FileStorage::storePublic($file['path'], pathinfo($file['name'], PATHINFO_FILENAME) . '.' . $file['extension'], $category, $file['mime'], $options);
        self::_discard($file);

        return $stored;
    }

/**
 * The rows of an element's value: one file (an array with its path) or a
 * list of them.
 *
 * @param mixed $value Value of Upload::files().
 * @return array<int, array<string, mixed>>
 */
    private static function _postedFiles($value): array {
        if (!is_array($value) || $value === []) {
            return [];
        }
        if (isset($value['path'])) {
            return [$value];
        }

        return array_values(array_filter($value, fn ($row) => is_array($row) && isset($row['path'])));
    }

/**
 * Checks one file and accepts it.
 *
 * @param string $path Path on disk.
 * @param string $name Name given by whoever sent it.
 * @param int $size Size in bytes.
 * @param bool $temporary Whether it is a file of the uploads store.
 * @param array $posted What the field posted for it (featured, position, description).
 * @return bool False when it is refused ($_error is set).
 */
    private function _add(string $path, string $name, int $size, bool $temporary, array $posted = []): bool {
        if (count($this->_files) + count($this->_kept) >= $this->_maxFiles) {
            $this->_error = $this->_maxFiles === 1 ? 'Pode enviar só um ficheiro.' : sprintf('Pode enviar no máximo %d ficheiros.', $this->_maxFiles);

            return false;
        }
        if ($size > $this->_maxBytes) {
            $this->_error = $this->_tooBigMessage();

            return false;
        }
        $mime = (string)(finfo_file(finfo_open(FILEINFO_MIME_TYPE), $path) ?: '');
        if (!isset($this->_allowedTypes[$mime])) {
            $this->_error = sprintf('Só são aceites ficheiros %s.', self::typeList($this->_allowedTypes));

            return false;
        }
        $this->_files[] = ['path' => $path, 'name' => $name, 'mime' => $mime, 'extension' => $this->_allowedTypes[$mime], 'temporary' => $temporary, 'posted' => $posted];

        return true;
    }

/**
 * Message for a file over the maximum size.
 *
 * @return string
 */
    private function _tooBigMessage(): string {
        return sprintf('Cada ficheiro pode ter no máximo %d MB.', intdiv($this->_maxBytes, 1024 * 1024));
    }

/**
 * Deletes a temporary upload once it is stored.
 *
 * @param array{path: string, temporary: bool} $file Accepted file.
 * @return void
 */
    private static function _discard(array $file): void {
        if ($file['temporary'] && is_file($file['path'])) {
            unlink($file['path']);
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
            self::_discard($file);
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
            self::_discard($file);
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
