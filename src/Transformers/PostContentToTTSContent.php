<?php

namespace VoiceThisText\VttForWordPress\Transformers;

class PostContentToTTSContent
{
    public function __construct(public string $content)
    {
    }

    public function transform()
    {
        $allowedTags = [
            'p' => [],
            'h1' => [],
            'h2' => [],
            'h3' => [],
            'h4' => [],
            'h5' => [],
            'h6' => [],
            'ul' => [],
            'ol' => [],
            'li' => [],
            'a' => ['href' => [], 'title' => []],
            'strong' => [],
            'em' => [],
            'i' => [],
            'blockquote' => [],
            'span' => [],
            'code' => [],
            'br' => [],
            'hr' => [],
            'sub' => [],
            'sup' => [],
            'del' => [],
            'u' => [],
            'cite' => [],
        ];

        $content = strip_shortcodes($this->content);

        // Remove html comments
        $content = preg_replace('/<!--(.*?)-->/', '', $content);

        // Remove whitespace between tags
        $content = preg_replace('/>\s+</', '><', $content);

        // Remove empty lines
        $content = preg_replace('/\s+/', ' ', $content);

        // Strip all HTML and return plain text for VTT API
        $content = wp_strip_all_tags($content);

        return trim($content);
    }
}
