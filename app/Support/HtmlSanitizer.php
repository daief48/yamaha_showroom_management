<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/** Whitelist HTML sanitizer for admin-authored rich text (no scripts, handlers, iframes, js: URLs). */
class HtmlSanitizer
{
    private const ALLOWED = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'a', 'h2', 'h3', 'h4', 'blockquote', 'hr', 'span', 'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];

    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'link', 'meta', 'noscript', 'template', 'head', 'title'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->loadHTML('<?xml encoding="utf-8" ?><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__root') ?? $doc->documentElement;
        if (! $root) {
            return e(strip_tags($html));
        }
        self::walk($root);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                if ($child->nodeType !== XML_TEXT_NODE) {
                    $node->removeChild($child); // comments, PIs, CDATA
                }

                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);

                continue;
            }
            self::walk($child);
            if (! in_array($tag, self::ALLOWED, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }
            self::attributes($child, $tag);
        }
    }

    private static function attributes(DOMElement $el, string $tag): void
    {
        $keep = match ($tag) {
            'a' => ['href', 'title'],
            'img' => ['src', 'alt'],
            default => [],
        };
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            if (! in_array($name, $keep, true)) {
                $el->removeAttribute($attr->name);

                continue;
            }
            if (in_array($name, ['href', 'src'], true) && ! self::safeUrl($attr->value, $name === 'href')) {
                $el->removeAttribute($attr->name);
            }
        }
        if ($tag === 'a') {
            $el->setAttribute('rel', 'noopener noreferrer nofollow');
            if ($el->hasAttribute('href') && preg_match('#^https?://#i', $el->getAttribute('href'))) {
                $el->setAttribute('target', '_blank');
            }
        }
    }

    private static function safeUrl(string $url, bool $allowMail): bool
    {
        $u = preg_replace('/[\x00-\x20]+/', '', html_entity_decode($url));
        if (preg_match('#^(https?://|/(?!/))#i', $u)) {
            return true;
        }

        return $allowMail && preg_match('#^(mailto:|tel:|\#)#i', $u) === 1;
    }
}
