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
        add_action('wp_enqueue_scripts', [$this, 'enqueueEmbedScript']);
    }

    public function apply($content)
    {
        global $post;

        if(! is_singular() || ! $post instanceof \WP_Post) {
            return $content;
        }

        if (! $this->shouldShowPlayer($post)) {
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

            // Get player settings
            $variant = SettingsPage::get('player_variant', 'default');
            $theme = SettingsPage::get('player_theme', 'auto');
            $color = SettingsPage::get('player_color', '');
            $mode = SettingsPage::get('player_mode', 'default');
            $toggleText = SettingsPage::get('toggle_text', '');
            $toggleStopText = SettingsPage::get('toggle_stop_text', '');
            $toggleVariant = SettingsPage::get('toggle_variant', 'outline');
            $showDownload = SettingsPage::get('show_download', '') === '1';
            $showVolume = SettingsPage::get('show_volume', '1') === '1';
            $showSpeed = SettingsPage::get('show_speed', '1') === '1';
            $transcript = SettingsPage::get('player_transcript', 'false');

            // Transcript sync via built-in player feature
            $enableTranscriptSync = SettingsPage::get('enable_transcript_sync', false);
            $transcriptTarget = '';
            if ($enableTranscriptSync) {
                $transcriptTarget = SettingsPage::get('content_selector', '.entry-content');
            }

            $player = View::render('player', compact(
                'generationId',
                'variant',
                'theme',
                'color',
                'mode',
                'toggleText',
                'toggleStopText',
                'toggleVariant',
                'showDownload',
                'showVolume',
                'showSpeed',
                'transcript',
                'transcriptTarget'
            ));

            if($append === 'top') {
                return $player . $originalContent;
            } elseif($append === 'bottom') {
                return $originalContent . $player;
            }
        }

        return $content;
    }

    public function enqueueEmbedScript()
    {
        if (!is_singular()) {
            return;
        }

        global $post;

        if (!$post instanceof \WP_Post) {
            return;
        }

        if (! $this->shouldShowPlayer($post)) {
            return;
        }

        // Check if this post type is supported
        $postTypes = SettingsPage::get('post_types', ['post']);
        if (!in_array($post->post_type, (array)$postTypes, true)) {
            return;
        }

        $append = SettingsPage::get('append_to_post', false);
        if (!$append) {
            return;
        }

        $generationId = get_post_meta($post->ID, '_vtt_generation_id', true);
        $status = get_post_meta($post->ID, '_vtt_generation_status', true);

        if (empty($generationId) || $status !== 'completed') {
            return;
        }

        $baseUrl = Api::getBaseUrl();
        wp_enqueue_script(
            'vtt-embed-script',
            esc_url_raw($baseUrl . '/js/embed.min.js'),
            [],
            VTTFORWORDPRESS_PLUGIN_VERSION,
            true
        );

        // Add transcript highlight styling if transcript sync is enabled
        $enableTranscriptSync = SettingsPage::get('enable_transcript_sync', false);
        if ($enableTranscriptSync) {
            wp_register_style('vtt-embed-inline-style', false, [], VTTFORWORDPRESS_PLUGIN_VERSION);
            wp_enqueue_style('vtt-embed-inline-style');
            wp_add_inline_style('vtt-embed-inline-style', '.vtt-word-active { background-color: rgba(251, 191, 36, 0.5); }');
        }
    }

    /**
     * Whether the player markup and embed script should be output for this post.
     *
     * @param \WP_Post $post
     * @return bool
     */
    protected function shouldShowPlayer(\WP_Post $post): bool
    {
        return (bool) apply_filters('vtt_should_show_player', true, $post);
    }
}
