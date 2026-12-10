<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\View\Helper;

use App\Core\Files\FileStorage;
use App\Core\Files\Photos;
use App\Core\Files\ResponsiveImages;
use Nata\ORM\Entity;
use Nata\View\Helper;

/**
 * Public images of the content (the photos of news, highlights, ...) in the size of each use and
 * for each screen density: `srcset` with the copies of ResponsiveImages and the
 * `sizes` of the use, the point of interest as object-position (the crops of
 * object-fit keep it), lazy loading below the fold.
 *
 * Smarty: `{Images->img of=$item sizes='(min-width: 768px) 160px, 88px' class='news-item-image'}`
 * (the cover of a content), `{Images->img photo=$photo title=$item->title number=2 sizes=…}`
 * (a photo of its gallery) and, for the cover photo of a freguesia (columns
 * cover_*), `{Images->img row=$tenant prefix='cover' sizes='100vw'}`.
 */
class Images extends Helper {

/**
 * An <img> of a photo of a content (App\Core\Files\Photos), or of the image
 * of a row with image columns (the cover photo of a freguesia: cover_path,
 * cover_alt, cover_decorative, cover_focus_x, cover_focus_y, cover_width,
 * cover_height).
 *
 * The alt text is the description given by whoever sent the photo; a photo
 * without one is "Fotografia N de <título>" (the management shows it as
 * missing). `decorative` beside a title that says the same (a thumbnail in a
 * list of links) gives alt="".
 *
 * @param array $params `of` (a content: its cover), `photo` (a file of
 *   Photos), or `row` with `prefix` of the columns; `sizes`, `class`, `eager`
 *   (true for the first image of the page), `decorative`, `title` and
 *   `number` (for the alt of a photo without a description; `title` defaults
 *   to the content's).
 * @return string HTML ('' without an image).
 */
    public function img(array $params): string {
        if (array_key_exists('of', $params) || array_key_exists('photo', $params)) {
            return $this->_photo($params);
        }
        $row = $params['row'] ?? null;
        $prefix = (string)($params['prefix'] ?? 'cover');
        $path = $row === null ? '' : (string)$row->get($prefix . '_path');
        if ($path === '') {
            return '';
        }
        $alt = !empty($params['decorative']) || $row->get($prefix . '_decorative') ? '' : (string)$row->get($prefix . '_alt');

        return $this->_tag($params, $path, $row->get($prefix . '_width') ? (int)$row->get($prefix . '_width') : null, $row->get($prefix . '_height') ? (int)$row->get($prefix . '_height') : null, $alt, [(int)($row->get($prefix . '_focus_x') ?? 50), (int)($row->get($prefix . '_focus_y') ?? 50)]);
    }

/**
 * An <img> of a photo, or of the cover of a content.
 *
 * @param array $params See img().
 * @return string
 */
    private function _photo(array $params): string {
        $content = $params['of'] ?? null;
        $photo = $params['photo'] ?? ($content instanceof Entity ? Photos::cover($content) : null);
        if (!$photo instanceof Entity || (string)$photo->path === '') {
            return '';
        }
        $title = (string)($params['title'] ?? ($content instanceof Entity ? ($content->get('title') ?: $content->get('name')) : ''));
        $alt = match (true) {
            !empty($params['decorative']) => '',
            $title === '' => trim((string)$photo->description),
            default => Photos::alt($photo, $title, (int)($params['number'] ?? 1)),
        };

        return $this->_tag($params, (string)$photo->path, $photo->width ? (int)$photo->width : null, $photo->height ? (int)$photo->height : null, $alt, Photos::focus($photo));
    }

/**
 * The <img> element.
 *
 * @param array $params See img().
 * @param string $path Key of the original.
 * @param int|null $width Width of the original.
 * @param int|null $height Height of the original.
 * @param string $alt Text alternative.
 * @param array{0: int, 1: int} $focus Point of interest (percent).
 * @return string
 */
    private function _tag(array $params, string $path, ?int $width, ?int $height, string $alt, array $focus): string {
        $attributes = [
            'src' => FileStorage::url($this->_defaultSource($path, $width)),
            'srcset' => ResponsiveImages::srcset($path, $width),
            'sizes' => (string)($params['sizes'] ?? '100vw'),
            'width' => $width,
            'height' => $height,
            'alt' => $alt,
            'class' => (string)($params['class'] ?? ''),
            'style' => sprintf('object-position: %d%% %d%%', $focus[0], $focus[1]),
            'loading' => empty($params['eager']) ? 'lazy' : null,
            'decoding' => 'async',
        ];
        if ($attributes['srcset'] === '') {
            unset($attributes['srcset'], $attributes['sizes']);
        }

        $html = '<img';
        foreach ($attributes as $name => $value) {
            if ($value === null || ($value === '' && $name !== 'alt')) {
                continue;
            }
            $html .= ' ' . $name . '="' . htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') . '"';
        }

        return $html . '>';
    }

/**
 * Address of a photo's copy closest to a width, escaped for an attribute
 * (`{Images->photoUrl photo=$photo width=1280}`: the link of a photo of the
 * gallery, opened by the lightbox or by the browser).
 *
 * @param array $params photo (a file of Photos), width.
 * @return string
 */
    public function photoUrl(array $params): string {
        $photo = $params['photo'] ?? null;
        if (!$photo instanceof Entity) {
            return '';
        }
        $path = ResponsiveImages::pathFor((string)$photo->path, $photo->width ? (int)$photo->width : null, (int)($params['width'] ?? 1280));

        return htmlspecialchars(FileStorage::url($path), ENT_QUOTES);
    }

/**
 * The text alternative of a photo of a content, escaped (see img()).
 *
 * @param array $params photo, title, number.
 * @return string
 */
    public function alt(array $params): string {
        $photo = $params['photo'] ?? null;
        if (!$photo instanceof Entity) {
            return '';
        }

        return htmlspecialchars(Photos::alt($photo, (string)($params['title'] ?? ''), (int)($params['number'] ?? 1)), ENT_QUOTES);
    }

/**
 * Address of a public file of the tenant, escaped for an attribute
 * (`{Images->url path=$tenant->coat_of_arms_path}`): /tenants/… on the local
 * disk, the public host of an object storage.
 *
 * @param array $params path: key in the public store.
 * @return string
 */
    public function url(array $params): string {
        return htmlspecialchars(FileStorage::url((string)($params['path'] ?? '')), ENT_QUOTES);
    }

/**
 * Default src: the 640 px copy when there is one (fallback of the srcset).
 *
 * @param string $path Key of the original.
 * @param int|null $width Width of the original.
 * @return string
 */
    private function _defaultSource(string $path, ?int $width): string {
        return in_array(640, ResponsiveImages::widthsFor($width), true) ? ResponsiveImages::variantPath($path, 640) : $path;
    }

}
