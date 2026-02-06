<?php

namespace VoiceThisText\VttForWordPress\Filters;

use VoiceThisText\VttForWordPress\View;
use VoiceThisText\VttForWordPress\Admin\SettingsPage;
use VoiceThisText\VttForWordPress\Client\Api;

class AddPlayerToPost
{
    public function __construct()
    {
        add_filter('the_content', [$this, 'apply']);
        add_action('wp_footer', [$this, 'addTranscriptSync']);
    }

    public function apply($content)
    {
        global $post;

        if(! is_singular()) {
            return $content;
        }

        $generationId = get_post_meta($post->ID, '_vtt_generation_id', true);

        // Check if this post type is supported
        $postTypes = SettingsPage::get('post_types', ['post']);
        if (!in_array($post->post_type, (array)$postTypes)) {
            return $content;
        }

        $append = SettingsPage::get('append_to_post', false);

        if(! $append) {
            return $content;
        }

        if (! empty($generationId)) {
            // Only show player if generation is completed
            $status = get_post_meta($post->ID, '_vtt_generation_status', true);

            if ($status !== 'completed') {
                return $content;
            }

            $originalContent = $content;

            $baseUrl = Api::getBaseUrl();
            $player = View::render('player', compact('generationId', 'baseUrl'));

            if($append === 'top') {
                return $player . $originalContent;
            } elseif($append === 'bottom') {
                return $originalContent . $player;
            }
        }

        return $content;
    }

    public function addTranscriptSync()
    {
        global $post;

        if (! is_singular()) {
            return;
        }

        $generationId = get_post_meta($post->ID, '_vtt_generation_id', true);
        // Check if this post type is supported
        $postTypes = SettingsPage::get('post_types', ['post']);
        if (!in_array($post->post_type, (array)$postTypes)) {
            return;
        }

        $enableTranscriptSync = SettingsPage::get('enable_transcript_sync', false);

        if (empty($generationId) || ! $enableTranscriptSync) {
            return;
        }

        // Only add transcript sync if generation is completed
        $status = get_post_meta($post->ID, '_vtt_generation_status', true);
        if ($status !== 'completed') {
            return;
        }

        $baseUrl = Api::getBaseUrl();
        $targetSelector = SettingsPage::get('content_selector', '.entry-content');

        echo View::render('transcript-sync', compact('generationId', 'baseUrl', 'targetSelector'));
    }
}
