<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace News;

use App\Core\Content\RichText;
use App\Core\Files\FileStorage;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\ORM\Entity;
use XMLWriter;

/**
 * The RSS 2.0 feed of the published news (/noticias.rss), written with
 * XMLWriter (every value escaped). Each item: title, absolute address (also
 * the guid), date, the summary (else the start of the text), category and the
 * image as an enclosure.
 */
class NewsFeed {

/**
 * Length of a description taken from the text, in characters.
 *
 * @var int
 */
    public const DESCRIPTION_LENGTH = 300;

/**
 * MIME type of an image by extension (the public images are JPG, PNG or WebP).
 *
 * @var array<string, string>
 */
    private const IMAGE_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

/**
 * The feed.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @param array<int, \Nata\ORM\Entity> $items Published news, newest first.
 * @param array<int, string> $categories Id => name of the categories.
 * @return string XML.
 */
    public static function xml(Tenant $tenant, array $items, array $categories): string {
        $base = 'https://' . $tenant->domain;
        $writer = new XMLWriter();
        $writer->openMemory();
        $writer->setIndent(true);
        $writer->startDocument('1.0', 'UTF-8');
        $writer->startElement('rss');
        $writer->writeAttribute('version', '2.0');
        $writer->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');
        $writer->startElement('channel');
        $writer->writeElement('title', 'Notícias da ' . $tenant->name);
        $writer->writeElement('link', $base . '/noticias');
        $writer->writeElement('description', 'As notícias publicadas no site da ' . $tenant->name . '.');
        $writer->writeElement('language', 'pt-PT');
        $writer->startElement('atom:link');
        $writer->writeAttribute('href', $base . '/noticias.rss');
        $writer->writeAttribute('rel', 'self');
        $writer->writeAttribute('type', 'application/rss+xml');
        $writer->endElement();
        if ($items !== []) {
            $writer->writeElement('lastBuildDate', self::_date($items[0]->published_at));
        }

        foreach ($items as $item) {
            $url = $base . '/noticias/' . $item->slug;
            $writer->startElement('item');
            $writer->writeElement('title', (string)$item->title);
            $writer->writeElement('link', $url);
            $writer->startElement('guid');
            $writer->writeAttribute('isPermaLink', 'true');
            $writer->text($url);
            $writer->endElement();
            $writer->writeElement('pubDate', self::_date($item->published_at));
            $writer->writeElement('description', self::description($item->summary, $item->body));
            if ($item->category_id && isset($categories[(int)$item->category_id])) {
                $writer->writeElement('category', $categories[(int)$item->category_id]);
            }
            $cover = $item->cover();
            $image = self::_image($cover);
            if ($image !== null) {
                $writer->startElement('enclosure');
                $writer->writeAttribute('url', FileStorage::absoluteUrl((string)$cover->path, $base));
                $writer->writeAttribute('length', (string)$image['length']);
                $writer->writeAttribute('type', $image['type']);
                $writer->endElement();
            }
            $writer->endElement();
        }

        $writer->endElement();
        $writer->endElement();
        $writer->endDocument();

        return $writer->outputMemory();
    }

/**
 * The description of an item: the summary, else the start of the text (plain
 * text, cut at a word).
 *
 * @param string|null $summary Summary.
 * @param string|null $body Body (rich text).
 * @return string
 */
    public static function description(?string $summary, ?string $body): string {
        $summary = trim((string)$summary);
        if ($summary !== '') {
            return $summary;
        }
        $text = trim((string)preg_replace('/\s+/u', ' ', RichText::toPlainText($body)));
        if (mb_strlen($text) <= self::DESCRIPTION_LENGTH) {
            return $text;
        }
        $cut = mb_substr($text, 0, self::DESCRIPTION_LENGTH - 1);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space !== false ? mb_substr($cut, 0, $space) : $cut, ' ,.;:') . '…';
    }

/**
 * A date in RFC 822 (stored in UTC).
 *
 * @param mixed $value published_at.
 * @return string
 */
    private static function _date(mixed $value): string {
        $date = $value instanceof DateTimeInterface ? $value : new DateTimeImmutable((string)$value, new DateTimeZone('UTC'));

        return $date->format(DATE_RSS);
    }

/**
 * Size and type of the cover of a news item, null when there is none.
 *
 * @param \Nata\ORM\Entity|null $cover Cover (App\Core\Files\Photos).
 * @return array{length: int, type: string}|null
 */
    private static function _image(?Entity $cover): ?array {
        $type = $cover === null ? null : (self::IMAGE_TYPES[strtolower(pathinfo((string)$cover->path, PATHINFO_EXTENSION))] ?? null);
        if ($type === null) {
            return null;
        }

        return ['length' => (int)$cover->size, 'type' => $type];
    }

}
