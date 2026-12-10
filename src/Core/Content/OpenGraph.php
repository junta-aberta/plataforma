<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Content;

use App\Core\Files\FileStorage;
use App\Core\Files\ResponsiveImages;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeInterface;
use Nata\ORM\Entity;

/**
 * Open Graph (and the matching Twitter card) of a public page: what Facebook,
 * WhatsApp and the other networks show when the page's link is shared (title,
 * description, image). Every page gets the defaults of the freguesia (its
 * name, the page's title and description, the cover photo or the coat of
 * arms); a page with its own content adds to them with App::_openGraph() (a
 * news item: type article, its image and date).
 */
class OpenGraph {

/**
 * Width of the copy used for the shared image (ResponsiveImages::WIDTHS):
 * enough for the large cards, small enough to load fast.
 *
 * @var int
 */
    public const IMAGE_WIDTH = 1280;

/**
 * Length of the description, in characters (the networks cut it anyway).
 *
 * @var int
 */
    public const DESCRIPTION_LENGTH = 300;

/**
 * An image of the content for the tags: the copy of IMAGE_WIDTH when the
 * original is wider, else the original; null without an image.
 *
 * @param string|null $path Path relative to public/.
 * @param int|null $width Width of the original.
 * @param int|null $height Height of the original.
 * @param string $alt Description (the title of the content for a decorative image).
 * @return array{path: string, width: int|null, height: int|null, alt: string}|null
 */
    public static function image(?string $path, ?int $width, ?int $height, string $alt): ?array {
        if ($path === null || $path === '') {
            return null;
        }
        if ($width !== null && $height !== null && in_array(self::IMAGE_WIDTH, ResponsiveImages::widthsFor($width), true)) {
            return ['path' => ResponsiveImages::variantPath($path, self::IMAGE_WIDTH), 'width' => self::IMAGE_WIDTH, 'height' => (int)round($height * self::IMAGE_WIDTH / $width), 'alt' => $alt];
        }

        return ['path' => $path, 'width' => $width ?: null, 'height' => $height ?: null, 'alt' => $alt];
    }

/**
 * The image of a page from a photo of its content (App\Core\Files\Photos):
 * the cover, described by its description or, without one, by the title.
 *
 * @param \Nata\ORM\Entity|null $photo Photo (null: none).
 * @param string $title Title of the content.
 * @return array|null See image().
 */
    public static function photo(?Entity $photo, string $title): ?array {
        if ($photo === null) {
            return null;
        }

        return self::image((string)$photo->path, $photo->width ? (int)$photo->width : null, $photo->height ? (int)$photo->height : null, trim((string)$photo->description) ?: $title);
    }

/**
 * The tags of a page, in order, as [attribute, property, content]: the
 * attribute of the meta is "name" for twitter:*, "property" for the others.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @param string $path Path of the page (the query is left out).
 * @param string $title Title of the page (without the freguesia's name).
 * @param string $description Description of the page ('' when none).
 * @param array $page What the page adds: type, title, description, image
 *   (self::image()), published_time (DateTimeInterface).
 * @return array<int, array{0: string, 1: string, 2: string}>
 */
    public static function tags(Tenant $tenant, string $path, string $title, string $description, array $page = []): array {
        $name = (string)$tenant->name;
        $title = trim((string)($page['title'] ?? $title)) ?: $name;
        $description = self::_shorten(trim((string)($page['description'] ?? $description)));
        $path = (string)strtok($path === '' ? '/' : $path, '?');
        $image = $page['image'] ?? self::_tenantImage($tenant);

        $tags = [
            ['og:site_name', $name],
            ['og:locale', 'pt_PT'],
            ['og:type', (string)($page['type'] ?? 'website')],
            ['og:title', $title],
            ['og:url', 'https://' . $tenant->domain . $path],
        ];
        if ($description !== '') {
            $tags[] = ['og:description', $description];
        }
        if ($image !== null) {
            $tags[] = ['og:image', FileStorage::absoluteUrl($image['path'], 'https://' . $tenant->domain)];
            if ($image['width'] && $image['height']) {
                $tags[] = ['og:image:width', (string)$image['width']];
                $tags[] = ['og:image:height', (string)$image['height']];
            }
            if ($image['alt'] !== '') {
                $tags[] = ['og:image:alt', $image['alt']];
            }
        }
        if (($page['published_time'] ?? null) instanceof DateTimeInterface) {
            $tags[] = ['article:published_time', $page['published_time']->format(DATE_ATOM)];
        }
        $large = $image !== null && (int)$image['width'] >= 600;
        $tags[] = ['twitter:card', $large ? 'summary_large_image' : 'summary'];

        return array_map(fn (array $tag): array => [str_starts_with($tag[0], 'twitter:') ? 'name' : 'property', $tag[0], $tag[1]], $tags);
    }

/**
 * The freguesia's own image: the cover photo, else the coat of arms.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @return array{path: string, width: int|null, height: int|null, alt: string}|null
 */
    private static function _tenantImage(Tenant $tenant): ?array {
        $cover = self::image($tenant->cover_path, $tenant->cover_width ? (int)$tenant->cover_width : null, $tenant->cover_height ? (int)$tenant->cover_height : null, (string)($tenant->cover_alt ?: $tenant->name));
        if ($cover !== null) {
            return $cover;
        }

        return self::image($tenant->coat_of_arms_path, null, null, 'Brasão da ' . $tenant->name);
    }

/**
 * A description cut at a word, with an ellipsis.
 *
 * @param string $text Text.
 * @return string
 */
    private static function _shorten(string $text): string {
        $text = (string)preg_replace('/\s+/u', ' ', $text);
        if (mb_strlen($text) <= self::DESCRIPTION_LENGTH) {
            return $text;
        }
        $cut = mb_substr($text, 0, self::DESCRIPTION_LENGTH - 1);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space !== false && $space > self::DESCRIPTION_LENGTH / 2 ? mb_substr($cut, 0, $space) : $cut, " ,.;:") . '…';
    }

}
