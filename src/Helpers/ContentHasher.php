<?php

namespace VoiceThisText\VttForWordPress\Helpers;

use VoiceThisText\VttForWordPress\Transformers\PostContentToTTSContent;

class ContentHasher
{
    /**
     * Generate a hash of the content that would be sent to the TTS API.
     */
    public static function hash(int $postId): string
    {
        $post = get_post($postId);

        if (!$post) {
            return '';
        }

        $title = get_the_title($postId);
        $content = (new PostContentToTTSContent($post->post_content))->transform();
        $text = $title . "\n\n" . $content;

        return md5($text);
    }

    /**
     * Check if content has changed since audio was generated.
     */
    public static function hasChanged(int $postId): bool
    {
        $storedHash = get_post_meta($postId, '_vtt_content_hash', true);

        if (empty($storedHash)) {
            return false;
        }

        return $storedHash !== self::hash($postId);
    }

    /**
     * Store the current content hash.
     */
    public static function store(int $postId): void
    {
        update_post_meta($postId, '_vtt_content_hash', self::hash($postId));
    }
}
