<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Content;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Formatted text of the contents (the text of the news, written with the
 * 'editor' element of the form builder, Quill). Only a fixed list of tags is
 * kept: paragraphs, headings (h2 and h3: the page's title is the h1), bold,
 * italic, links (http, https, mailto, tel and paths of the site), lists,
 * quotes, line breaks and images of the site itself (public files of the
 * tenant, with their description). Everything else is unwrapped (its text
 * stays) or dropped (scripts, styles, frames, forms), and every attribute but
 * href, src and alt goes away. Quill's lists (<ol> with <li data-list>) become
 * <ul> and <ol>. A text without tags (the plain text of before) becomes
 * paragraphs, one per blank line.
 *
 * clean() runs when saving and again when showing, so the page never depends
 * on what is stored.
 */
class RichText {

/**
 * Tags kept (others are unwrapped).
 *
 * @var array<string, true>
 */
    private const KEPT = ['p' => true, 'h2' => true, 'h3' => true, 'strong' => true, 'em' => true, 'a' => true, 'ul' => true, 'ol' => true, 'li' => true, 'blockquote' => true, 'br' => true, 'img' => true];

/**
 * Tags renamed to a kept one.
 *
 * @var array<string, string>
 */
    private const RENAMED = ['b' => 'strong', 'i' => 'em', 'h1' => 'h2', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3', 'div' => 'p', 'pre' => 'p'];

/**
 * Tags dropped with their content.
 *
 * @var array<string, true>
 */
    private const DROPPED = ['script' => true, 'style' => true, 'iframe' => true, 'object' => true, 'embed' => true, 'form' => true, 'input' => true, 'button' => true, 'select' => true, 'textarea' => true, 'svg' => true, 'math' => true, 'template' => true, 'noscript' => true, 'head' => true, 'title' => true, 'meta' => true, 'link' => true];

/**
 * Block tags (a text node directly inside the root is wrapped in a paragraph).
 *
 * @var array<string, true>
 */
    private const BLOCKS = ['p' => true, 'h2' => true, 'h3' => true, 'ul' => true, 'ol' => true, 'blockquote' => true];

/**
 * The text, cleaned (safe to print without escaping).
 *
 * @param string|null $html Formatted text (or plain text of before).
 * @return string
 */
    public static function clean(?string $html): string {
        $html = trim((string)$html);
        if ($html === '') {
            return '';
        }
        // Formatted text has the tags of an editor; anything else (the plain
        // text of before, even with a "<" in it) is plain text, escaped.
        if (!preg_match('/<(p|h[1-6]|ul|ol|li|blockquote|br|strong|em|b|i|u|s|a|div|span|img|pre)[\s>\/]/i', $html)) {
            return self::fromPlainText($html);
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"?><div id="rich-text-root">' . $html . '</div>', LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = null;
        foreach ($document->getElementsByTagName('div') as $div) {
            if ($div->getAttribute('id') === 'rich-text-root') {
                $root = $div;
                break;
            }
        }
        if ($root === null) {
            return self::fromPlainText(strip_tags($html));
        }

        $output = new DOMDocument('1.0', 'UTF-8');
        $container = $output->createElement('div');
        $output->appendChild($container);
        self::_copyChildren($root, $container, $output);
        self::_wrapLooseInline($container, $output);
        self::_removeEmpty($container);

        $result = '';
        foreach ($container->childNodes as $child) {
            $result .= $output->saveHTML($child);
        }

        return trim($result);
    }

/**
 * Plain text as paragraphs (one per blank line; a single line break stays).
 *
 * @param string|null $text Plain text.
 * @return string
 */
    public static function fromPlainText(?string $text): string {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string)$text));
        if ($text === '') {
            return '';
        }
        $paragraphs = preg_split('/\n\s*\n/', $text) ?: [];
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph !== '') {
                $html .= '<p>' . str_replace("\n", '<br>', htmlspecialchars($paragraph, ENT_QUOTES | ENT_HTML5, 'UTF-8')) . '</p>';
            }
        }

        return $html;
    }

/**
 * The text without its formatting (search results, excerpts, the length).
 *
 * @param string|null $html Formatted text.
 * @return string
 */
    public static function toPlainText(?string $html): string {
        $html = self::clean($html);
        $html = preg_replace('/<\/(p|h2|h3|li|blockquote)>|<br>/i', "$0\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/[ \t]+/", ' ', preg_replace("/\n{2,}/", "\n", $text) ?? $text) ?? $text);
    }

/**
 * Copies the allowed nodes of $from into $to.
 *
 * @param \DOMNode $from Source.
 * @param \DOMNode $to Destination.
 * @param \DOMDocument $output Destination document.
 * @return void
 */
    private static function _copyChildren(DOMNode $from, DOMNode $to, DOMDocument $output): void {
        foreach ($from->childNodes as $child) {
            if ($child instanceof DOMText) {
                $to->appendChild($output->createTextNode($child->textContent));
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (isset(self::DROPPED[$tag])) {
                continue;
            }
            $tag = self::RENAMED[$tag] ?? $tag;
            if ($tag === 'ol' || $tag === 'ul') {
                self::_copyList($child, $to, $output);
                continue;
            }
            if (!isset(self::KEPT[$tag])) {
                self::_copyChildren($child, $to, $output);
                continue;
            }
            $element = self::_element($child, $tag, $output);
            if ($element === null) {
                self::_copyChildren($child, $to, $output);
                continue;
            }
            $to->appendChild($element);
            if ($tag !== 'br' && $tag !== 'img') {
                self::_copyChildren($child, $element, $output);
            }
        }
    }

/**
 * A list. Quill 2 writes every list as <ol> and says the kind in each item's
 * data-list (bullet or ordered): consecutive items of the same kind become one
 * <ul> or <ol>.
 *
 * @param \DOMElement $list Source list.
 * @param \DOMNode $to Destination.
 * @param \DOMDocument $output Destination document.
 * @return void
 */
    private static function _copyList(DOMElement $list, DOMNode $to, DOMDocument $output): void {
        $defaultKind = strtolower($list->tagName) === 'ul' ? 'ul' : 'ol';
        $current = null;
        $currentKind = null;
        foreach ($list->childNodes as $child) {
            if (!$child instanceof DOMElement || strtolower($child->tagName) !== 'li') {
                continue;
            }
            $dataList = $child->getAttribute('data-list');
            $kind = $dataList === 'bullet' ? 'ul' : ($dataList === 'ordered' ? 'ol' : $defaultKind);
            if ($current === null || $kind !== $currentKind) {
                $current = $output->createElement($kind);
                $to->appendChild($current);
                $currentKind = $kind;
            }
            $item = $output->createElement('li');
            $current->appendChild($item);
            self::_copyChildren($child, $item, $output);
        }
    }

/**
 * A kept element with its allowed attributes, or null when it cannot be kept
 * (a link to an unsafe address, an image from outside the site).
 *
 * @param \DOMElement $source Source element.
 * @param string $tag Tag of the copy.
 * @param \DOMDocument $output Destination document.
 * @return \DOMElement|null
 */
    private static function _element(DOMElement $source, string $tag, DOMDocument $output): ?DOMElement {
        if ($tag === 'a') {
            $href = trim($source->getAttribute('href'));
            if (!self::_isSafeLink($href)) {
                return null;
            }
            $element = $output->createElement('a');
            $element->setAttribute('href', $href);

            return $element;
        }
        if ($tag === 'img') {
            $src = trim($source->getAttribute('src'));
            if (!preg_match('#^/tenants/\d+/[A-Za-z0-9/_.-]+\.(jpe?g|png|webp)$#', $src) || str_contains($src, '..')) {
                return null;
            }
            $element = $output->createElement('img');
            $element->setAttribute('src', $src);
            $element->setAttribute('alt', trim($source->getAttribute('alt')));

            return $element;
        }

        return $output->createElement($tag);
    }

/**
 * Whether a link may be kept: http(s), mailto, tel, or a path of the site.
 *
 * @param string $href Address.
 * @return bool
 */
    private static function _isSafeLink(string $href): bool {
        if ($href === '' || preg_match('/[\x00-\x20]/', $href)) {
            return false;
        }
        if (preg_match('#^(https?://|mailto:|tel:)#i', $href)) {
            return true;
        }

        return str_starts_with($href, '/') && !str_starts_with($href, '//') || str_starts_with($href, '#');
    }

/**
 * Text and inline tags directly inside the root go into paragraphs.
 *
 * @param \DOMElement $container Root.
 * @param \DOMDocument $output Document.
 * @return void
 */
    private static function _wrapLooseInline(DOMElement $container, DOMDocument $output): void {
        $paragraph = null;
        foreach (iterator_to_array($container->childNodes) as $child) {
            $isBlock = $child instanceof DOMElement && isset(self::BLOCKS[strtolower($child->tagName)]);
            if ($isBlock) {
                $paragraph = null;
                continue;
            }
            if ($child instanceof DOMText && trim($child->textContent) === '' && $paragraph === null) {
                $container->removeChild($child);
                continue;
            }
            if ($paragraph === null) {
                $paragraph = $output->createElement('p');
                $container->insertBefore($paragraph, $child);
            }
            $paragraph->appendChild($child);
        }
    }

/**
 * Removes the blocks without text nor image (Quill's empty lines,
 * <p><br></p>) and the line breaks at the ends of a block.
 *
 * @param \DOMElement $container Root.
 * @return void
 */
    private static function _removeEmpty(DOMElement $container): void {
        // Innermost first: a list whose items were all empty goes too.
        foreach (array_reverse(iterator_to_array($container->getElementsByTagName('*'))) as $element) {
            $tag = strtolower($element->tagName);
            if (!in_array($tag, ['p', 'h2', 'h3', 'li', 'blockquote', 'strong', 'em', 'a', 'ul', 'ol'], true) || $element->parentNode === null) {
                continue;
            }
            while ($element->lastChild instanceof DOMElement && strtolower($element->lastChild->tagName) === 'br') {
                $element->removeChild($element->lastChild);
            }
            while ($element->firstChild instanceof DOMElement && strtolower($element->firstChild->tagName) === 'br') {
                $element->removeChild($element->firstChild);
            }
            if (trim($element->textContent) === '' && $element->getElementsByTagName('img')->length === 0) {
                $element->parentNode->removeChild($element);
            }
        }
    }

}
