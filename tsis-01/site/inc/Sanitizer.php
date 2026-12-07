<?php
/**
 * Sanitizer: server-side HTML allow-list for posts (FR-08, design decision 3).
 *
 * The HTML is parsed with DOMDocument and then written out again from scratch:
 * - allowed tags are rebuilt with only their allowed attributes,
 * - unknown tags are removed but their text is kept,
 * - dangerous containers (script, style, iframe ...) are removed with their content,
 * - comments are removed, all text is escaped.
 *
 * rules() is printed as JSON in admin/edit.php and used by assets/editor.js,
 * so the live preview uses exactly the same allow-list.
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

final class Sanitizer
{
    public const TAGS = [
        'b', 'strong', 'i', 'em', 'u', 's', 'p', 'br', 'h3',
        'blockquote', 'code', 'pre', 'ul', 'ol', 'li', 'a', 'img',
    ];
    public const VOID_TAGS = ['br', 'img'];
    /** Removed together with everything inside them. */
    public const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet',
        'noscript', 'template', 'textarea', 'select', 'option', 'button', 'form', 'input',
        'svg', 'math', 'head', 'title', 'meta', 'link', 'base', 'audio', 'video', 'canvas',
    ];
    /**
     * Allowed attributes per tag: list of allowed URL schemes, or null for plain text.
     * "local" means a photo from the site's own gallery, an img src like /uploads/<name> (see ImageStore).
     */
    public const ATTRIBUTES = [
        'a' => ['href' => ['http', 'https', 'mailto']],
        'img' => ['src' => ['https', 'local'], 'alt' => null],
    ];
    /** An element without this (valid) attribute is dropped. */
    public const REQUIRED = ['img' => 'src'];
    /** Added when missing (accessibility: every image has an alt attribute). */
    public const DEFAULTS = ['img' => ['alt' => '']];
    /** Always set by the server (review findings 6 and 20): no referrer to other sites, lazy loading. */
    public const FIXED = ['img' => ['referrerpolicy' => 'no-referrer', 'loading' => 'lazy', 'decoding' => 'async']];
    public const MAX_DEPTH = 100;

    public static function rules(): array
    {
        return [
            'tags' => self::TAGS,
            'void' => self::VOID_TAGS,
            'dropWithContent' => self::DROP_WITH_CONTENT,
            'attributes' => self::ATTRIBUTES,
            'required' => self::REQUIRED,
            'defaults' => self::DEFAULTS,
            'maxDepth' => self::MAX_DEPTH,
            'localImage' => self::localImagePattern(),
        ];
    }

    public static function clean(string $html): string
    {
        $html = str_replace("\0", '', $html);
        if (trim($html) === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'
            . $html . '</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $doc->getElementsByTagName('body')->item(0);
        return $body === null ? '' : self::children($body, 0);
    }

    /** Same check as cleanUrl() in assets/editor.js. Returns the URL or null if not allowed. */
    public static function cleanUrl(string $value, array $schemes): ?string
    {
        $url = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $value), ' ');
        if (in_array('local', $schemes, true) && preg_match('/' . self::localImagePattern() . '/D', $url)) {
            return $url; // a photo from the gallery, on this site
        }
        if (!preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $m)) {
            return null; // relative and scheme-less URLs are not allowed
        }
        $scheme = strtolower($m[1]);
        if ($scheme === 'local' || !in_array($scheme, $schemes, true)) { // "local" is not a real scheme
            return null;
        }
        if (($scheme === 'http' || $scheme === 'https') && !preg_match('#^https?://[^/ ]#i', $url)) {
            return null;
        }
        return $url;
    }

    /** Regular expression (PHP and JavaScript) for the address of a gallery photo, e.g. /uploads/<32 hex>.jpg */
    public static function localImagePattern(): string
    {
        return '^' . preg_quote(ImageStore::urlPrefix(), '/') . ImageStore::NAME_PATTERN . '$';
    }

    private static function children(DOMNode $parent, int $depth): string
    {
        if ($depth > self::MAX_DEPTH) {
            return '';
        }
        $out = '';
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMCdataSection) {
                continue;
            }
            if ($node instanceof DOMText) {
                $out .= self::escape($node->nodeValue ?? '');
                continue;
            }
            if (!$node instanceof DOMElement) {
                continue; // comments, processing instructions ...
            }
            $tag = strtolower($node->nodeName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                continue;
            }
            if (!in_array($tag, self::TAGS, true)) {
                $out .= self::children($node, $depth + 1); // unwrap: keep the text, drop the tag
                continue;
            }

            $attributes = [];
            foreach (self::ATTRIBUTES[$tag] ?? [] as $name => $schemes) {
                if (!$node->hasAttribute($name)) {
                    continue;
                }
                $value = $node->getAttribute($name);
                if ($schemes !== null) {
                    $value = self::cleanUrl($value, $schemes);
                    if ($value === null) {
                        continue;
                    }
                }
                $attributes[$name] = $value;
            }
            $required = self::REQUIRED[$tag] ?? null;
            if ($required !== null && !isset($attributes[$required])) {
                continue;
            }
            foreach (self::DEFAULTS[$tag] ?? [] as $name => $value) {
                if (!isset($attributes[$name])) {
                    $attributes[$name] = $value;
                }
            }
            foreach (self::FIXED[$tag] ?? [] as $name => $value) {
                $attributes[$name] = $value;
            }

            $attrHtml = '';
            foreach ($attributes as $name => $value) {
                $attrHtml .= ' ' . $name . '="' . self::escape($value) . '"';
            }
            if (in_array($tag, self::VOID_TAGS, true)) {
                $out .= '<' . $tag . $attrHtml . '>';
            } else {
                $out .= '<' . $tag . $attrHtml . '>' . self::children($node, $depth + 1) . '</' . $tag . '>';
            }
        }
        return $out;
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
