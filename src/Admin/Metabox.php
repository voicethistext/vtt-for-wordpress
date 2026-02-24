<?php

namespace VoiceThisText\VttForWordPress\Admin;

use VoiceThisText\VttForWordPress\View;
use VoiceThisText\VttForWordPress\Client\Api;
use VoiceThisText\VttForWordPress\Helpers\ContentHasher;

class Metabox
{
    public function __construct()
    {
        add_action('add_meta_boxes', [$this, 'register']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
        add_action('wp_ajax_vtt_delete_audio', [$this, 'deleteAudio']);
    }

    public function enqueue($hook): void
    {
        if (!in_array($hook, ['post.php', 'post-new.php'])) {
            return;
        }

        wp_enqueue_script(
            'vtt-metabox',
            plugin_dir_url(VTTFORWORDPRESS_PLUGIN_FILE) . 'assets/js/metabox.js',
            [],
            VTTFORWORDPRESS_PLUGIN_VERSION,
            true
        );

        wp_localize_script('vtt-metabox', 'vttMetabox', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('vtt_generate_audio'),
            'postId' => get_the_ID(),
            'i18n' => [
                'generating' => __('Generating audio...', 'voicethistext'),
                'confirmDelete' => __('Are you sure you want to delete the audio?', 'voicethistext'),
                'error' => __('An error occurred', 'voicethistext'),
            ]
        ]);

        wp_enqueue_style(
            'vtt-metabox',
            plugin_dir_url(VTTFORWORDPRESS_PLUGIN_FILE) . 'assets/css/metabox.css',
            [],
            VTTFORWORDPRESS_PLUGIN_VERSION
        );

        // Enqueue embed script for metabox player preview
        $postId = get_the_ID();
        if ($postId) {
            $generationId = get_post_meta($postId, '_vtt_generation_id', true);
            $status = get_post_meta($postId, '_vtt_generation_status', true);

            if (!empty($generationId) && $status === 'completed') {
                $baseUrl = Api::getBaseUrl();
                wp_enqueue_script(
                    'vtt-embed-script',
                    esc_url_raw($baseUrl . '/js/embed.min.js'),
                    [],
                    VTTFORWORDPRESS_PLUGIN_VERSION,
                    ['strategy' => 'defer']
                );
            }
        }
    }

    public function register(): void
    {
        if (!SettingsPage::get('api_key')) {
            return;
        }

        $postTypes = SettingsPage::get('post_types', ['post']);

        foreach ((array)$postTypes as $postType) {
            add_meta_box(
                'vtt-audio-generation',
                __('VoiceThisText', 'voicethistext'),
                [$this, 'render'],
                $postType,
                'side',
                'default'
            );
        }
    }

    public function render(\WP_Post $post): void
    {
        $generationId = get_post_meta($post->ID, '_vtt_generation_id', true);
        $status = get_post_meta($post->ID, '_vtt_generation_status', true);
        $generatedAt = get_post_meta($post->ID, '_vtt_audio_generated_at', true);
        $error = get_post_meta($post->ID, '_vtt_error', true);
        $baseUrl = Api::getBaseUrl();
        $contentChanged = ContentHasher::hasChanged($post->ID);

        // Auto-check status if stuck in pending/processing (webhook may have failed)
        if (!empty($generationId) && in_array($status, ['pending', 'processing'])) {
            $status = $this->syncGenerationStatus($post->ID, $generationId, $status);
            $generatedAt = get_post_meta($post->ID, '_vtt_audio_generated_at', true);
            $error = get_post_meta($post->ID, '_vtt_error', true);
        }

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Internal view renderer returns trusted plugin template HTML.
        echo View::render('admin.metabox', compact(
            'post',
            'generationId',
            'status',
            'generatedAt',
            'error',
            'baseUrl',
            'contentChanged'
        ));
    }

    /**
     * Sync generation status from API (fallback when webhook fails)
     */
    private function syncGenerationStatus(int $postId, string $generationId, string $currentStatus): string
    {
        $apiKey = SettingsPage::get('api_key');
        if (empty($apiKey)) {
            return $currentStatus;
        }

        $response = (new Api($apiKey))->getGeneration($generationId);

        if ($response->isError() || $response->status() !== 200) {
            return $currentStatus;
        }

        $data = $response->json();
        $apiStatus = $data['data']['status'] ?? null;

        if (!$apiStatus || $apiStatus === $currentStatus) {
            return $currentStatus;
        }

        // Update local status to match API
        update_post_meta($postId, '_vtt_generation_status', $apiStatus);

        if ($apiStatus === 'completed') {
            $completedAt = $data['data']['completed_at'] ?? current_time('mysql');
            update_post_meta($postId, '_vtt_audio_generated_at', $completedAt);
            delete_post_meta($postId, '_vtt_error');
        } elseif ($apiStatus === 'failed') {
            $error = $data['data']['error'] ?? __('Generation failed', 'voicethistext');
            update_post_meta($postId, '_vtt_error', $error);
        }

        return $apiStatus;
    }

    public function deleteAudio(): void
    {
        if (!check_ajax_referer('vtt_generate_audio', 'nonce', false)) {
            wp_send_json_error(['message' => __('Invalid security token', 'voicethistext')]);
        }

        $postId = isset($_POST['postId']) ? absint($_POST['postId']) : 0;

        if (!$postId || !current_user_can('edit_post', $postId)) {
            wp_send_json_error(['message' => __('Permission denied', 'voicethistext')]);
        }

        delete_post_meta($postId, '_vtt_generation_id');
        delete_post_meta($postId, '_vtt_generation_status');
        delete_post_meta($postId, '_vtt_audio_generated_at');
        delete_post_meta($postId, '_vtt_audio_regenerated_at');
        delete_post_meta($postId, '_vtt_generation_started_at');
        delete_post_meta($postId, '_vtt_content_hash');
        delete_post_meta($postId, '_vtt_error');

        wp_send_json_success([
            'message' => __('Audio deleted successfully', 'voicethistext'),
        ]);
    }
}
