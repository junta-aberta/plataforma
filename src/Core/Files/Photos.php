<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Files;

use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use Traversable;

/**
 * The photos of a content (a news item, a highlight, a page, an event, an
 * album): public files attached to the record (`files.attached_to_*`, the
 * association 'Photos'), in order (`position`), each with its description
 * (`description`, the text alternative) and one of them featured (`featured`):
 * the cover, used where the content shows one image (lists, the large
 * highlight, og:image). The others make the gallery of the content's page.
 *
 * In the management they are one NataPHP upload field with several files
 * (App\Form\Traits\UploadFieldTrait::photosField()): "Capa" marks the cover,
 * dragging changes the order and each file has its description, all posted by
 * the field. Without JavaScript the field is a plain file input (new photos
 * go after the others) and each saved photo has its description, "Capa" (a
 * radio button) and "Retirar" (a box).
 */
class Photos {

/**
 * Name of the association (files.attached_to_association).
 *
 * @var string
 */
    public const ASSOCIATION = 'Photos';

/**
 * Most photos of a content.
 *
 * @var int
 */
    public const MAX = 20;

/**
 * Name of the hidden input that says the form was sent without JavaScript
 * (inside the <noscript> of the upload widget): `_photos_without_js[<field>]`.
 *
 * @var string
 */
    public const WITHOUT_JS_INPUT = '_photos_without_js';

/**
 * Name of the "Retirar" boxes of the photos without JavaScript:
 * `_photos_remove[<field>][]` = id of the file.
 *
 * @var string
 */
    public const REMOVE_INPUT = '_photos_remove';

/**
 * Name of the descriptions of the photos without JavaScript:
 * `_photos_description[<field>][<id of the file>]`.
 *
 * @var string
 */
    public const DESCRIPTION_INPUT = '_photos_description';

/**
 * Name of the choice of the cover without JavaScript: `_photos_cover[<field>]`
 * = id of the file.
 *
 * @var string
 */
    public const COVER_INPUT = '_photos_cover';

/**
 * Declares the association 'Photos' of a table (the core's polymorphic
 * hasMany, as marcarte's Logo and Cover): `contain('Photos')` gives the
 * photos of each record in order.
 *
 * @param \Nata\ORM\Table $table Table of the content.
 * @return void
 */
    public static function associate(Table $table): void {
        $table->hasMany(self::ASSOCIATION, [
            'className' => 'Files.Files',
            'polymorphic' => true,
            'foreignKey' => 'attached_to_id',
            'foreignModel' => 'attached_to_model',
            'foreignAssociationName' => 'attached_to_association',
            // A contained polymorphic association filters by model, not by its name.
            'conditions' => ['attached_to_association' => self::ASSOCIATION],
            'sort' => [self::ASSOCIATION . '.position' => 'ASC', self::ASSOCIATION . '.id' => 'ASC'],
        ]);
    }

/**
 * The photos of a record, in order: the contained ones, or read now.
 *
 * @param \Nata\ORM\Entity $record Content.
 * @return array<int, \Nata\ORM\Entity>
 */
    public static function of(Entity $record): array {
        // Contained photos are entities; the form's value of the field (arrays) is not.
        $loaded = $record->get('photos');
        if ($loaded instanceof Traversable) {
            $loaded = iterator_to_array($loaded);
        }
        if (is_array($loaded) && ($loaded === [] || reset($loaded) instanceof Entity) && !$record->isDirty('photos')) {
            return array_values($loaded);
        }
        if ($record->isNew() || !$record->id) {
            return [];
        }

        return TableRegistry::get('Files.Files')->find()
            ->where([
                'Files.attached_to_model' => $record->source(),
                'Files.attached_to_id' => (int)$record->id,
                'Files.attached_to_association' => self::ASSOCIATION,
            ])
            ->order(['Files.position' => 'ASC', 'Files.id' => 'ASC'])
            ->all()
            ->toArray();
    }

/**
 * The cover of a record: the featured photo, or the first.
 *
 * @param \Nata\ORM\Entity $record Content.
 * @return \Nata\ORM\Entity|null
 */
    public static function cover(Entity $record): ?Entity {
        $photos = self::of($record);
        foreach ($photos as $photo) {
            if ($photo->featured) {
                return $photo;
            }
        }

        return $photos[0] ?? null;
    }

/**
 * The photos other than the cover (the gallery of the content's page).
 *
 * @param \Nata\ORM\Entity $record Content.
 * @return array<int, \Nata\ORM\Entity>
 */
    public static function gallery(Entity $record): array {
        $cover = self::cover($record);

        return array_values(array_filter(self::of($record), fn (Entity $photo) => $cover === null || (int)$photo->id !== (int)$cover->id));
    }

/**
 * Text alternative of a photo: its description, or "Fotografia N de <title>"
 * when it has none (the management warns about it).
 *
 * @param \Nata\ORM\Entity $photo Photo.
 * @param string $title Title of the content.
 * @param int $number Number of the photo (from 1).
 * @return string
 */
    public static function alt(Entity $photo, string $title, int $number): string {
        $description = trim((string)$photo->description);

        return $description !== '' ? $description : sprintf('Fotografia %d de %s', $number, $title);
    }

/**
 * Value of the upload field for a record's photos (the core fills its box
 * with them: the cover, the order and the description of each).
 *
 * @param \Nata\ORM\Entity $record Content.
 * @return array<int, array<string, mixed>>
 */
    public static function fieldValue(Entity $record): array {
        // The core gives each photo its preview through the NataPHP store.
        FileStorage::nataStore(FileStorage::PUBLIC);
        $value = [];
        foreach (self::of($record) as $photo) {
            $value[] = [
                'id' => (int)$photo->id,
                'path' => (string)$photo->path,
                'store' => (string)$photo->store,
                'name' => (string)$photo->name,
                'basename' => (string)$photo->name,
                'hash' => (string)$photo->hash,
                'mime' => (string)$photo->mime,
                'size' => (int)$photo->size,
                'width' => (int)$photo->width,
                'height' => (int)$photo->height,
                'featured' => (int)(bool)$photo->featured,
                'position' => (int)$photo->position,
                'description' => (string)$photo->description,
            ];
        }

        return $value;
    }

/**
 * The photos of the field of a form, checked: the new ones (sent to the
 * uploads store, or with the plain file input) and those the record already
 * has that came back in the field.
 *
 * @param \Nata\Form\Form $form Validated form.
 * @param string $field Name of the upload field.
 * @param \Nata\ORM\Entity $record Content (new or saved).
 * @param int $maxFiles Maximum number of photos.
 * @param array|null $files $_FILES (tests), or null for the request's.
 * @param array|null $post The request's POST (tests), or null for $_POST.
 * @return \App\Core\Files\Uploads Error in error().
 */
    public static function fromForm(Form $form, string $field, Entity $record, int $maxFiles, ?array $files = null, ?array $post = null): Uploads {
        $post = $post ?? $_POST;
        $photos = self::of($record);
        $current = array_map(fn (Entity $photo) => (string)$photo->path, $photos);
        if (!empty($post[self::WITHOUT_JS_INPUT][$field])) {
            // Without JavaScript the field posts only the new files: those kept count as well.
            $removeIds = array_map('intval', (array)($post[self::REMOVE_INPUT][$field] ?? []));
            $keptCount = count(array_filter($photos, fn (Entity $photo) => !in_array((int)$photo->id, $removeIds, true)));
            $uploads = Uploads::fromForm($form, $field, Uploads::IMAGES, $maxFiles, ResponsiveImages::MAX_UPLOAD_BYTES, $files, $current);
            if ($uploads->error() === null && $keptCount + $uploads->count() > $maxFiles) {
                return Uploads::failed($maxFiles === 1 ? 'Pode ter só uma fotografia: marque «Retirar» na atual para enviar outra.' : sprintf('Pode ter no máximo %d fotografias: retire alguma antes de juntar outras.', $maxFiles));
            }

            return $uploads;
        }

        return Uploads::fromForm($form, $field, Uploads::IMAGES, $maxFiles, ResponsiveImages::MAX_UPLOAD_BYTES, $files, $current);
    }

/**
 * Point of interest of a photo (percent from the left and from the top),
 * kept in its metadata: the part that is never cut in the crops.
 *
 * @param \Nata\ORM\Entity $photo Photo.
 * @return array{0: int, 1: int}
 */
    public static function focus(Entity $photo): array {
        $metadata = self::metadata($photo);

        return [(int)($metadata['focus_x'] ?? 50), (int)($metadata['focus_y'] ?? 50)];
    }

/**
 * Saves the point of interest of a photo.
 *
 * @param \Nata\ORM\Entity $photo Photo.
 * @param int $x Percent from the left.
 * @param int $y Percent from the top.
 * @return void
 */
    public static function setFocus(Entity $photo, int $x, int $y): void {
        $metadata = ['focus_x' => max(0, min(100, $x)), 'focus_y' => max(0, min(100, $y))] + self::metadata($photo);
        if (self::metadata($photo) === $metadata) {
            return;
        }
        $photo->set('metadata', $metadata);
        TableRegistry::get('Files.Files')->save($photo);
    }

/**
 * The metadata of a file as an array (the JSON column).
 *
 * @param \Nata\ORM\Entity $photo File.
 * @return array<string, mixed>
 */
    public static function metadata(Entity $photo): array {
        $metadata = $photo->get('metadata');
        if (is_string($metadata)) {
            $metadata = json_decode($metadata, true);
        }

        return is_array($metadata) ? $metadata : [];
    }

/**
 * Saves the photos of a saved record: removes those taken out of the field
 * (or, without JavaScript, those with "Retirar" checked), updates the cover,
 * order and description of those kept, and stores the new ones (with their
 * copies in several widths). Exactly one photo stays featured.
 *
 * @param \Nata\ORM\Entity $record Saved content.
 * @param \App\Core\Files\Uploads $uploads The field, from fromForm().
 * @param string $field Name of the upload field.
 * @param string $category Category of the public files (e.g. 'news').
 * @param array|null $post The request's POST (tests), or null for $_POST.
 * @return void
 */
    public static function save(Entity $record, Uploads $uploads, string $field, string $category, ?array $post = null): void {
        $post = $post ?? $_POST;
        $withoutJavaScript = !empty($post[self::WITHOUT_JS_INPUT][$field]);
        $removeIds = array_map('intval', (array)($post[self::REMOVE_INPUT][$field] ?? []));
        $files = TableRegistry::get('Files.Files');

        $kept = $uploads->kept();
        $order = [];
        foreach (self::of($record) as $photo) {
            $path = (string)$photo->path;
            $removed = $withoutJavaScript ? in_array((int)$photo->id, $removeIds, true) : !isset($kept[$path]);
            if ($removed) {
                ResponsiveImages::delete($path);

                continue;
            }
            if ($withoutJavaScript) {
                $id = (int)$photo->id;
                if (isset($post[self::DESCRIPTION_INPUT][$field][$id])) {
                    $description = trim((string)$post[self::DESCRIPTION_INPUT][$field][$id]);
                    $photo->set('description', $description !== '' ? mb_substr($description, 0, 255) : null);
                }
                if (isset($post[self::COVER_INPUT][$field])) {
                    $photo->set('featured', (int)((int)$post[self::COVER_INPUT][$field] === $id));
                }
            } else {
                $posted = $kept[$path];
                $photo->set('featured', (int)!empty($posted['featured']));
                $photo->set('position', (int)($posted['position'] ?? 0));
                $description = trim((string)($posted['description'] ?? ''));
                $photo->set('description', $description !== '' ? mb_substr($description, 0, 255) : null);
            }
            $order[] = $photo;
        }

        $next = count($order);
        foreach ($uploads->accepted() as $file) {
            $posted = $file['posted'];
            $description = trim((string)($posted['description'] ?? ''));
            $photo = Uploads::storePublicFile($file, $category, [
                'attachedTo' => $record,
                'association' => self::ASSOCIATION,
                'featured' => !empty($posted['featured']),
                'position' => $posted !== [] ? (int)($posted['position'] ?? $next) : $next,
                'description' => $description !== '' ? $description : null,
            ]);
            $next++;
            // The size shown (a photo turned by its EXIF data), with the copies in several widths.
            $size = ResponsiveImages::generate((string)$photo->path);
            if ($size !== null) {
                $photo->set('width', $size['width']);
                $photo->set('height', $size['height']);
            }
            $order[] = $photo;
        }

        usort($order, fn (Entity $a, Entity $b) => [(int)$a->position, (int)$a->id] <=> [(int)$b->position, (int)$b->id]);
        $featured = null;
        foreach ($order as $photo) {
            if ($photo->featured && $featured === null) {
                $featured = $photo;
            }
        }
        $featured = $featured ?? ($order[0] ?? null);
        foreach ($order as $position => $photo) {
            $photo->set('position', $position);
            $photo->set('featured', (int)($featured !== null && $photo === $featured));
            $files->save($photo);
        }
        $record->unsetProperty('photos');
    }

/**
 * Deletes the photos of a record (with their copies): when it is deleted.
 *
 * @param \Nata\ORM\Entity $record Content.
 * @return void
 */
    public static function deleteAll(Entity $record): void {
        foreach (self::of($record) as $photo) {
            ResponsiveImages::delete((string)$photo->path);
        }
        $record->unsetProperty('photos');
    }

}
