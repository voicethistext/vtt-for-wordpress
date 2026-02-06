<?php

namespace VoiceThisText\VttForWordPress\Actions;

use VoiceThisText\VttForWordPress\Admin\SettingsPage;
use VoiceThisText\VttForWordPress\Client\Api;
use VoiceThisText\VttForWordPress\View;

class RegenerateAudioGeneration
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

        \VoiceThisText\VttForWordPress\Jobs\RegenerateAudioGenerationJob::dispatch(null, [
            'postId' => $postId,
        ]);

        wp_send_json_success([
            'html' => View::render('actions.in-progress'),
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

        if (empty($generationId)) {
            // Job hasn't created the generation yet
            $payload['mayPoll'] = true;
        } else {
            // Check status from API
            $status = $this->checkGenerationStatus($generationId, $postId);

            if ($status === 'completed') {
                $payload['mayPoll'] = false;
                $payload['html'] = '';
            } elseif ($status === 'failed') {
                $payload['mayPoll'] = false;
                $payload['html'] = '<p style="color: red;">Audio regeneration failed.</p>';
            } else {
                // Still pending/processing
                $payload['mayPoll'] = true;
            }
        }

        wp_send_json_success($payload);
    }

    protected function checkGenerationStatus(string $generationId, int $postId): string
    {
        $client = new Api(SettingsPage::get('api_key'));
        $response = $client->get('audio-generations/' . $generationId);

        if ($response->isError() || $response->status() !== 200) {
            return 'pending';
        }

        $data = $response->json();
        $status = $data['data']['status'] ?? 'pending';

        // Update the stored status
        update_post_meta($postId, '_vtt_generation_status', $status);

        return $status;
    }

    public function render()
    {
        return View::render('actions.regenerate-audio-generation', [
            'class' => $this,
            'generationId' => get_post_meta(get_the_ID(), '_vtt_generation_id', true)
        ]);
    }
}
