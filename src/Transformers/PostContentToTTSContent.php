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
            'blockquote' => [],
        ];

        $content = strip_shortcodes($this->content);

        // Remove html comments
        $content = preg_replace('/<!--(.*?)-->/', '', $content);

        // Strip tags but keep allowed ones
        $content = strip_tags($content, array_keys($allowedTags));

        // Normalize whitespace (multiple spaces/newlines to single space, but preserve tag structure)
        $content = preg_replace('/>\s+</', '><', $content);
        $content = preg_replace('/\s+/', ' ', $content);

        return trim($content);
    }
}
