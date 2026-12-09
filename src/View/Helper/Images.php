<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\View\Helper;

use App\Core\Files\ResponsiveImages;
use Nata\View\Helper;

/**
 * Public images of the content (news, highlights) in the size of each use and
 * for each screen density: `srcset` with the copies of ResponsiveImages and the
 * `sizes` of the use, the point of interest as object-position (the crops of
 * object-fit keep it), lazy loading below the fold.
 *
 * Smarty: `{Images->img row=$item sizes='(min-width: 768px) 160px, 88px' class='news-item-image'}`.
 * The cover photo of a freguesia has the same columns with the prefix cover_:
 * `{Images->img row=$tenant prefix='cover' sizes='100vw'}`.
 */
class Images extends Helper {

/**
 * An <img> of the image of a row (columns image_path, image_alt,
 * image_decorative, image_focus_x, image_focus_y, image_width, image_height).
 *
 * The alt text is always the description given by whoever sent the image
 * (alt="" only when they marked it as decorative, or while its description
 * is missing, which the management shows); `decorative` beside a title that
 * says the same (a thumbnail in a list of links) gives alt="" as well.
 *
 * @param array $params `row` (entity), `sizes`, `class`, `eager` (true for the
 *   first image of the page), `decorative`, `prefix` of the columns (default
 *   'image').
 * @return string HTML ('' without an image).
 */
    public function img(array $params): string {
        $row = $params['row'] ?? null;
        $prefix = (string)($params['prefix'] ?? 'image');
        $path = $row === null ? '' : (string)$row->get($prefix . '_path');
        if ($path === '') {
            return '';
        }
        $width = $row->get($prefix . '_width') ? (int)$row->get($prefix . '_width') : null;
        $height = $row->get($prefix . '_height') ? (int)$row->get($prefix . '_height') : null;
        $alt = !empty($params['decorative']) || $row->get($prefix . '_decorative') ? '' : (string)$row->get($prefix . '_alt');
        $focus = sprintf('%d%% %d%%', (int)($row->get($prefix . '_focus_x') ?? 50), (int)($row->get($prefix . '_focus_y') ?? 50));

        $attributes = [
            'src' => '/' . $this->_defaultSource($path, $width),
            'srcset' => ResponsiveImages::srcset($path, $width),
            'sizes' => (string)($params['sizes'] ?? '100vw'),
            'width' => $width,
            'height' => $height,
            'alt' => $alt,
            'class' => (string)($params['class'] ?? ''),
            'style' => 'object-position: ' . $focus,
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
 * Source for browsers without srcset: the 640 px copy when there is one.
 *
 * @param string $path Path of the original.
 * @param int|null $width Width of the original.
 * @return string
 */
    private function _defaultSource(string $path, ?int $width): string {
        return in_array(640, ResponsiveImages::widthsFor($width), true) ? ResponsiveImages::variantPath($path, 640) : $path;
    }

}
