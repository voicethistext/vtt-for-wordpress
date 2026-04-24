<?php

namespace VoiceThisText\VttForWordPress\Actions;

use VoiceThisText\VttForWordPress\View;

class GenerateAudioGeneration
{
    private static $instance = null;

    public static function init()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function __construct()
    {
        add_action('wp_ajax_'.sanitize_key(__CLASS__).'_handle', [$this, 'handle']);
        add_action('wp_ajax_'.sanitize_key(__CLASS__).'_poll', [$this, 'poll']);
    }

    public function handle()
    {
        if (!check_ajax_referer('vtt_generate_audio', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid security token']);
        }

        $postId = isset($_POST['postId']) ? absint($_POST['postId']) : null;

        if (empty($postId)) {
            wp_send_json_error(['message' => 'No post id found for this request']);
        }

        if (!current_user_can('edit_post', $postId)) {
            wp_send_json_error(['message' => 'You do not have permission to edit this post']);
        }

        // Store when generation started for timeout tracking
        update_post_meta($postId, '_vtt_generation_started_at', time());

        \VoiceThisText\VttForWordPress\Jobs\GenerateAudioGenerationJob::dispatch(null, [
            'postId' => $postId
        ]);

        wp_send_json_success([
            'mayPoll' => true,
        ]);
    }

    public function poll()
    {
        if (!check_ajax_referer('vtt_generate_audio', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid security token']);
        }

        $postId = isset($_POST['postId']) ? absint($_POST['postId']) : null;

        if (empty($postId)) {
            wp_send_json_error(['message' => 'No post id found for this request']);
        }

        if (!current_user_can('edit_post', $postId)) {
            wp_send_json_error(['message' => 'You do not have permission to edit this post']);
        }

        $payload = [];
        $generationId = get_post_meta($postId, '_vtt_generation_id', true);
        $status = get_post_meta($postId, '_vtt_generation_status', true);
        $startedAt = (int) get_post_meta($postId, '_vtt_generation_started_at', true);
        $timeout = 5 * MINUTE_IN_SECONDS;

        // Check for timeout (fallback if webhook fails)
        if ($startedAt && (time() - $startedAt) > $timeout && $status !== 'completed') {
            update_post_meta($postId, '_vtt_generation_status', 'failed');
            update_post_meta($postId, '_vtt_error', __('Generation timed out', 'voicethistext'));
            delete_post_meta($postId, '_vtt_generation_started_at');
            $payload['mayPoll'] = false;
            $payload['status'] = 'failed';
            $payload['error'] = __('Generation timed out', 'voicethistext');
            wp_send_json_success($payload);
        }

        if ($status === 'completed') {
            delete_post_meta($postId, '_vtt_generation_started_at');
            $payload['mayPoll'] = false;
            $payload['status'] = 'completed';
        } elseif ($status === 'failed') {
            delete_post_meta($postId, '_vtt_generation_started_at');
            $payload['mayPoll'] = false;
            $payload['status'] = 'failed';
            $payload['error'] = get_post_meta($postId, '_vtt_error', true) ?: __('Audio generation failed.', 'voicethistext');
        } else {
            $payload['mayPoll'] = true;
        }

        wp_send_json_success($payload);
    }

    public function render()
    {
        return View::render('actions.generate-audio-generation', ['class' => $this]);
    }
}
