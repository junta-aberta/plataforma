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
 */
class Images extends Helper {

/**
 * An <img> of the image of a row (columns image_path, image_alt,
 * image_decorative, image_focus_x, image_focus_y, image_width, image_height).
 *
 * The alt text is always the description given by whoever sent the image
 * (alt="" only when they marked it as decorative, or while its description
 * is missing, which the management shows).
 *
 * @param array $params `row` (entity), `sizes`, `class`, `eager` (true for the
 *   first image of the page).
 * @return string HTML ('' without an image).
 */
    public function img(array $params): string {
        $row = $params['row'] ?? null;
        $path = $row === null ? '' : (string)$row->get('image_path');
        if ($path === '') {
            return '';
        }
        $width = $row->get('image_width') ? (int)$row->get('image_width') : null;
        $height = $row->get('image_height') ? (int)$row->get('image_height') : null;
        $alt = $row->get('image_decorative') ? '' : (string)$row->get('image_alt');
        $focus = sprintf('%d%% %d%%', (int)($row->get('image_focus_x') ?? 50), (int)($row->get('image_focus_y') ?? 50));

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
