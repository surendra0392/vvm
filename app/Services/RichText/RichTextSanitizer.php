<?php

namespace App\Services\RichText;

use App\Models\MediaAsset;
use App\Support\SafeDestination;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

final class RichTextSanitizer
{
    public const int MAX_BYTES = 204800;

    public const int MAX_DEPTH = 12;

    /** @var list<string> */
    private const array ALLOWED_TAGS = [
        'p', 'h2', 'h3', 'h4', 'strong', 'em', 'u',
        'ul', 'ol', 'li', 'blockquote', 'hr', 'br',
        'a', 'figure', 'img', 'figcaption',
    ];

    /** @var list<string> */
    private const array DROP_WITH_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'noscript', 'template', 'form', 'input', 'textarea', 'select', 'button',
    ];

    public function sanitize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        if (strlen($trimmed) > self::MAX_BYTES) {
            $trimmed = mb_strcut($trimmed, 0, self::MAX_BYTES, 'UTF-8');
        }

        if (! $this->containsHtmlTags($trimmed)) {
            return $this->plainTextToHtml($trimmed);
        }

        $dom = $this->parseHtml($trimmed);
        $root = $dom->getElementById('vvm-richtext-root');
        if (! $root instanceof DOMElement) {
            return $this->plainTextToHtml(strip_tags($trimmed));
        }

        $output = $this->renderCleanChildren($root, 0);
        $output = trim($output);

        return $output === '' ? null : $output;
    }

    /** @return list<string> */
    public function validateSafe(?string $input): array
    {
        if ($input === null || trim($input) === '') {
            return [];
        }

        $errors = [];

        if (strlen($input) > self::MAX_BYTES) {
            $errors[] = 'Rich text content exceeds the maximum allowed payload size (200 KB).';
        }

        if (preg_match('/<\s*(script|iframe|object|embed|svg|style)\b/i', $input) === 1) {
            $errors[] = 'Rich text content contains disallowed HTML elements.';
        }

        if (preg_match('/\bon[a-z]+\s*=/i', $input) === 1) {
            $errors[] = 'Rich text content contains disallowed inline event attributes.';
        }

        if (preg_match('/\b(javascript|vbscript|data)\s*:/i', $input) === 1) {
            $errors[] = 'Rich text content contains disallowed executable URLs.';
        }

        if ($this->containsHtmlTags($input)) {
            $dom = $this->parseHtml($input);
            $root = $dom->getElementById('vvm-richtext-root');
            if ($root instanceof DOMElement) {
                $this->inspectMediaAndDepth($root, 0, $errors);
            }
        }

        return array_values(array_unique($errors));
    }

    /** @return list<array<string, mixed>> */
    public function toAst(?string $input): array
    {
        $clean = $this->sanitize($input);
        if ($clean === null) {
            return [];
        }

        $dom = $this->parseHtml($clean);
        $root = $dom->getElementById('vvm-richtext-root');
        if (! $root instanceof DOMElement) {
            return [];
        }

        return $this->nodesToAst($root, 0);
    }

    public function toPlainText(?string $input): string
    {
        if ($input === null || trim($input) === '') {
            return '';
        }

        $text = html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '</h2>', '</h3>', '</h4>', '</blockquote>', '<br>', '<br/>', '<br />'], "\n", $input)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }

    public function isSafeHref(string $href): bool
    {
        $href = trim($href);
        if ($href === '') {
            return false;
        }

        if (str_starts_with($href, '#')) {
            return preg_match('/^#[A-Za-z0-9_-]{1,100}$/', $href) === 1;
        }

        if (str_starts_with($href, 'mailto:')) {
            return filter_var(substr($href, 7), FILTER_VALIDATE_EMAIL) !== false;
        }

        if (str_starts_with($href, 'tel:')) {
            return preg_match('/^tel:\+?[0-9\s().-]{5,30}$/', $href) === 1;
        }

        return SafeDestination::internal($href) || SafeDestination::external($href);
    }

    private function containsHtmlTags(string $value): bool
    {
        return preg_match('/<\/?[a-z][a-z0-9]*(?:\s[^>]*)?>/i', $value) === 1;
    }

    private function plainTextToHtml(string $text): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $paragraphs = preg_split("/\n{2,}/", $normalized) ?: [];
        $html = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            $escaped = htmlspecialchars($paragraph, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $escaped = str_replace("\n", '<br>', $escaped);
            $html[] = '<p>'.$escaped.'</p>';
        }

        return implode("\n", $html);
    }

    private function parseHtml(string $html): DOMDocument
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="vvm-richtext-root">'.$html.'</div></body></html>';
        $dom->loadHTML('<?xml encoding="UTF-8">'.$wrapped, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $dom;
    }

    private function renderCleanChildren(DOMNode $parent, int $depth): string
    {
        if ($depth > self::MAX_DEPTH) {
            return htmlspecialchars($parent->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $out = '';
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMText) {
                $out .= htmlspecialchars($child->wholeText, ENT_QUOTES | ENT_HTML5, 'UTF-8');

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT_TAGS, true)) {
                continue;
            }

            $tag = match ($tag) {
                'b' => 'strong',
                'i' => 'em',
                'h1' => 'h2',
                'h5', 'h6' => 'h4',
                default => $tag,
            };

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                $out .= $this->renderCleanChildren($child, $depth + 1);

                continue;
            }

            if ($tag === 'br' || $tag === 'hr') {
                $out .= "<{$tag}>";

                continue;
            }

            if ($tag === 'img') {
                $out .= $this->renderCleanImage($child);

                continue;
            }

            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                $inner = $this->renderCleanChildren($child, $depth + 1);
                if (! $this->isSafeHref($href)) {
                    $out .= $inner;

                    continue;
                }
                $attrs = ' href="'.htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8').'"';
                if (SafeDestination::external($href)) {
                    $attrs .= ' target="_blank" rel="noopener noreferrer"';
                }
                $out .= "<a{$attrs}>{$inner}</a>";

                continue;
            }

            $inner = $this->renderCleanChildren($child, $depth + 1);
            $out .= "<{$tag}>{$inner}</{$tag}>";
        }

        return $out;
    }

    private function renderCleanImage(DOMElement $img): string
    {
        $assetIdRaw = trim($img->getAttribute('data-media-asset-id'));
        if ($assetIdRaw === '' || ! ctype_digit($assetIdRaw)) {
            return '';
        }

        $asset = MediaAsset::query()->find((int) $assetIdRaw);
        if ($asset === null) {
            return '';
        }

        $alt = trim($img->getAttribute('alt'));
        if ($alt === '') {
            $alt = (string) ($asset->alt_text ?? $asset->title);
        }

        $src = $asset->publicUrl('hero') ?? $asset->publicUrl() ?? '/admin/media/'.$asset->id.'/file?variant=card';

        return '<img data-media-asset-id="'.$asset->id.'" src="'
            .htmlspecialchars($src, ENT_QUOTES | ENT_HTML5, 'UTF-8')
            .'" alt="'.htmlspecialchars($alt, ENT_QUOTES | ENT_HTML5, 'UTF-8').'">';
    }

    /** @param list<string> $errors */
    private function inspectMediaAndDepth(DOMNode $parent, int $depth, array &$errors): void
    {
        if ($depth > self::MAX_DEPTH) {
            $errors[] = 'Rich text nesting exceeds maximum allowed depth.';

            return;
        }

        foreach ($parent->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if ($tag === 'img') {
                $assetIdRaw = trim($child->getAttribute('data-media-asset-id'));
                if ($assetIdRaw === '' || ! ctype_digit($assetIdRaw)) {
                    $errors[] = 'Embedded images must be selected from the Media Library.';
                } else {
                    $asset = MediaAsset::query()->find((int) $assetIdRaw);
                    if ($asset === null) {
                        $errors[] = "Embedded media asset #{$assetIdRaw} does not exist.";
                    }
                }
            }

            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                if ($href !== '' && ! $this->isSafeHref($href)) {
                    $errors[] = 'Rich text contains an unsafe hyperlink destination.';
                }
            }

            $this->inspectMediaAndDepth($child, $depth + 1, $errors);
        }
    }

    /** @return list<array<string, mixed>> */
    private function nodesToAst(DOMNode $parent, int $depth): array
    {
        if ($depth > self::MAX_DEPTH) {
            return [];
        }

        $nodes = [];
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMText) {
                if ($child->wholeText !== '') {
                    $nodes[] = ['type' => 'text', 'text' => $child->wholeText];
                }

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                continue;
            }

            $node = ['type' => $tag];

            if ($tag === 'a') {
                $href = $child->getAttribute('href');
                $node['href'] = $href;
                if (SafeDestination::external($href)) {
                    $node['target'] = '_blank';
                    $node['rel'] = 'noopener noreferrer';
                }
            } elseif ($tag === 'img') {
                $assetId = (int) $child->getAttribute('data-media-asset-id');
                $asset = $assetId > 0 ? MediaAsset::query()->find($assetId) : null;
                $node['media_asset_id'] = $assetId;
                $node['alt'] = $child->getAttribute('alt');
                $node['src'] = $asset?->publicUrl('hero') ?? $asset?->publicUrl();
                $node['is_public'] = $asset?->isPubliclyDeliverable() ?? false;
            }

            if ($tag !== 'br' && $tag !== 'hr' && $tag !== 'img') {
                $node['children'] = $this->nodesToAst($child, $depth + 1);
            }

            $nodes[] = $node;
        }

        return $nodes;
    }
}
