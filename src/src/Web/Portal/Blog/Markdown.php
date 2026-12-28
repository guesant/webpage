<?php

declare(strict_types=1);

namespace App\Web\Portal\Blog;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

final class Markdown
{
    /** @var array<string, true> */
    private const ALLOWED_ELEMENTS = [
        'a' => true,
        'blockquote' => true,
        'br' => true,
        'code' => true,
        'del' => true,
        'em' => true,
        'h1' => true,
        'h2' => true,
        'h3' => true,
        'h4' => true,
        'h5' => true,
        'h6' => true,
        'hr' => true,
        'li' => true,
        'ol' => true,
        'p' => true,
        'pre' => true,
        's' => true,
        'strong' => true,
        'table' => true,
        'tbody' => true,
        'td' => true,
        'th' => true,
        'thead' => true,
        'tr' => true,
        'ul' => true,
    ];

    private const LINK_TARGET = 'href';
    private const DOCUMENT_VERSION = '1.0';
    private const ENCODING = 'UTF-8';
    private const FRAGMENT_ROOT = 'content';
    private const FRAGMENT_START = '<?xml encoding="' . self::ENCODING . '"><div id="' . self::FRAGMENT_ROOT . '">';
    private const FRAGMENT_END = '</div>';
    private const EMPTY_FRAGMENT = '';
    private const ALLOWED_URL_PREFIXES = [
        '#',
        'https://',
        'http://',
        'mailto:',
    ];

    /** @var array<string, true> */
    private const ALLOWED_ATTRIBUTES = [
        'class' => true,
        'colspan' => true,
        'id' => true,
        self::LINK_TARGET => true,
        'rowspan' => true,
        'title' => true,
    ];

    private const MARKDOWN_OPTIONS = [
        'html_input' => 'strip',
        'allow_unsafe_links' => false,
        'table' => [
            'wrap' => [
                'enabled' => true,
                'attributes' => ['class' => 'table-responsive'],
            ],
        ],
        'heading_permalink' => [
            'id_prefix' => '',
            'fragment_prefix' => '',
            'insert' => 'none',
            'symbol' => '',
            'apply_id_to_heading' => true,
        ],
    ];

    private MarkdownConverter $converter;

    public function __construct()
    {
        $environment = new Environment(self::MARKDOWN_OPTIONS);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new HeadingPermalinkExtension());
        $environment->addExtension(new TableExtension());
        $this->converter = new MarkdownConverter($environment);
    }

    public function render(string $body): string
    {
        return (string) $this->converter->convert($body);
    }

    public function sanitizeHtml(string $html): string
    {
        $document = new \DOMDocument(
            self::DOCUMENT_VERSION,
            self::ENCODING,
        );
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            self::FRAGMENT_START . $html . self::FRAGMENT_END,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById(self::FRAGMENT_ROOT);

        if (!$root instanceof \DOMElement) {
            return self::EMPTY_FRAGMENT;
        }

        $this->sanitizeChildren($root);
        $result = '';

        foreach ($root->childNodes as $child) {
            if ($child instanceof \DOMNode) {
                $result .= $document->saveHTML($child);
            }
        }

        return $result;
    }

    private function sanitizeChildren(\DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if (!$child instanceof \DOMElement) {
                continue;
            }

            $name = strtolower($child->tagName);

            if (!isset(self::ALLOWED_ELEMENTS[$name])) {
                $parent->removeChild($child);

                continue;
            }

            $attributes = $child->attributes;

            if ($attributes === null) {
                $this->sanitizeChildren($child);

                continue;
            }

            foreach ($attributes as $attribute) {
                if (!$attribute instanceof \DOMAttr) {
                    continue;
                }

                $attributeName = strtolower($attribute->nodeName);

                if (!isset(self::ALLOWED_ATTRIBUTES[$attributeName])) {
                    $child->removeAttributeNode($attribute);

                    continue;
                }

                if ($attributeName === self::LINK_TARGET && !$this->isSafeUrl($attribute->nodeValue ?? self::EMPTY_FRAGMENT)) {
                    $child->removeAttribute(self::LINK_TARGET);
                }
            }

            $this->sanitizeChildren($child);
        }
    }

    private function isSafeUrl(string $url): bool
    {
        $normalized = strtolower(trim($url));

        if ($normalized === self::EMPTY_FRAGMENT) {
            return true;
        }

        foreach (self::ALLOWED_URL_PREFIXES as $prefix) {
            if (str_starts_with(
                $normalized,
                $prefix,
            )) {
                return true;
            }
        }

        return false;
    }
}
