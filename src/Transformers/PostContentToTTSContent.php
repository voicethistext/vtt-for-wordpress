<?php

namespace VoiceThisText\VttForWordPress\Transformers;

class PostContentToTTSContent
{
    private const SKIP_CLASS = 'audio-skip';

    private const INLINE_TAGS = [
        'span',
        'a',
        'strong',
        'em',
        'b',
        'i',
        'small',
        'sub',
        'sup',
        'code',
        'mark',
        'abbr',
        'cite',
        'dfn',
        'kbd',
        'samp',
        'var',
        'time',
        'u',
        's',
        'del',
        'ins',
    ];

    public function __construct(public string $content)
    {
    }

    public function transform()
    {
        $skipAttributes = [
            'class' => true,
            'data-audio-skip' => true,
        ];

        $allowedTags = [
            'p' => $skipAttributes,
            'h1' => $skipAttributes,
            'h2' => $skipAttributes,
            'h3' => $skipAttributes,
            'h4' => $skipAttributes,
            'h5' => $skipAttributes,
            'h6' => $skipAttributes,
            'ul' => $skipAttributes,
            'ol' => $skipAttributes,
            'li' => $skipAttributes,
            'blockquote' => $skipAttributes,
            // Inline exclusions: <span class="audio-skip">…</span>
            'span' => $skipAttributes,
        ];

        $content = strip_shortcodes($this->content);

        // Remove html comments (including Gutenberg block comments)
        $content = preg_replace('/<!--(.*?)-->/s', '', $content);

        // Rewrite skip-marked elements (figure, div, etc.) into tags the API allowlist keeps
        $content = $this->promoteSkipRegions($content);

        // Normalize whitespace while preserving tag structure
        $content = preg_replace('/>\s+</', '><', $content);
        $content = preg_replace('/\s+/', ' ', $content);

        // Keep allowed tags and audio-skip markers (class / data-audio-skip)
        return trim(wp_kses($content, $allowedTags));
    }

    /**
     * Convert any element marked for audio exclusion into a p/span with class="audio-skip".
     *
     * Gutenberg often puts audio-skip on wrappers we strip later (figure, div, …).
     * Without this step, their text (e.g. image captions) bleeds through as spoken content.
     */
    private function promoteSkipRegions(string $content): string
    {
        if (
            $content === ''
            || (
                stripos($content, self::SKIP_CLASS) === false
                && stripos($content, 'data-audio-skip') === false
            )
        ) {
            return $content;
        }

        $previous = libxml_use_internal_errors(true);

        $dom = new \DOMDocument();
        $wrapped = '<div id="vtt-root">'.$content.'</div>';

        $dom->loadHTML(
            '<?xml encoding="utf-8" ?>'.$wrapped,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        $root = $dom->getElementById('vtt-root');
        if (! $root) {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            return $content;
        }

        $xpath = new \DOMXPath($dom);
        $nodes = $xpath->query(
            '//*[@data-audio-skip or contains(concat(" ", normalize-space(@class), " "), " '.self::SKIP_CLASS.' ")]',
            $root
        );

        if ($nodes === false) {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            return $content;
        }

        $targets = [];
        foreach ($nodes as $node) {
            if (! $node instanceof \DOMElement) {
                continue;
            }

            // Only outermost skip regions — everything inside is excluded as one unit
            if ($this->hasSkipAncestor($node, $root)) {
                continue;
            }

            $targets[] = $node;
        }

        foreach ($targets as $node) {
            $parent = $node->parentNode;
            if (! $parent) {
                continue;
            }

            $text = $this->extractReadableText($node);

            // e.g. image with audio-skip but no caption — drop entirely
            if ($text === '') {
                $parent->removeChild($node);

                continue;
            }

            $wrapper = $dom->createElement(
                $this->shouldUseInlineSkipWrapper($node) ? 'span' : 'p'
            );
            $wrapper->setAttribute('class', self::SKIP_CLASS);
            $wrapper->appendChild($dom->createTextNode($text));
            $parent->replaceChild($wrapper, $node);
        }

        $result = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $result .= $dom->saveHTML($child);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $result;
    }

    private function hasSkipAncestor(\DOMElement $node, \DOMElement $root): bool
    {
        $parent = $node->parentNode;

        while ($parent instanceof \DOMElement && $parent !== $root) {
            if ($this->elementIsSkipMarked($parent)) {
                return true;
            }
            $parent = $parent->parentNode;
        }

        return false;
    }

    private function elementIsSkipMarked(\DOMElement $element): bool
    {
        if ($element->hasAttribute('data-audio-skip')) {
            return true;
        }

        $class = $element->getAttribute('class');
        if ($class === '') {
            return false;
        }

        return in_array(self::SKIP_CLASS, preg_split('/\s+/', $class, -1, PREG_SPLIT_NO_EMPTY) ?: [], true);
    }

    private function shouldUseInlineSkipWrapper(\DOMElement $node): bool
    {
        return in_array(strtolower($node->tagName), self::INLINE_TAGS, true);
    }

    /**
     * Collect visible text from a node, inserting spaces between block-level children
     * so group/figure content does not collapse into "OneTwo".
     */
    private function extractReadableText(\DOMNode $node): string
    {
        if ($node instanceof \DOMText) {
            return $node->wholeText;
        }

        if (! $node instanceof \DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);

        if ($tag === 'br') {
            return ' ';
        }

        // Images contribute nothing useful to narration
        if ($tag === 'img') {
            return '';
        }

        $parts = [];
        foreach ($node->childNodes as $child) {
            $part = $this->extractReadableText($child);
            if (trim($part) !== '') {
                $parts[] = $part;
            }
        }

        $joined = implode($this->isBlockLikeElement($node) ? ' ' : '', $parts);

        return trim(preg_replace('/\s+/u', ' ', $joined) ?? '');
    }

    private function isBlockLikeElement(\DOMElement $element): bool
    {
        $blockTags = [
            'address', 'article', 'aside', 'blockquote', 'div', 'dl', 'dt', 'dd',
            'fieldset', 'figcaption', 'figure', 'footer', 'form', 'h1', 'h2', 'h3',
            'h4', 'h5', 'h6', 'header', 'hr', 'li', 'main', 'nav', 'ol', 'p',
            'pre', 'section', 'table', 'ul',
        ];

        return in_array(strtolower($element->tagName), $blockTags, true);
    }
}
