<?php

namespace Jeffreyvr\VTTForWordpress\Actions;

use Jeffreyvr\VTTForWordpress\View;
use Jeffreyvr\VTTForWordpress\Admin\Settings;
use Jeffreyvr\VTTForWordpress\Client\Api;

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
        $postId = $_POST['postId'] ?? null;

        if (empty($postId)) {
            wp_send_json_error(['message' => 'No post id found for this request']);
        }

        \Jeffreyvr\VTTForWordpress\Jobs\RegenerateAudioGenerationJob::dispatch(null, [
            'postId' => $_POST['postId'],
        ]);

        wp_send_json_success([
            'html' => View::render('actions.in-progress'),
            'mayPoll' => true,
        ]);
    }

    public function poll()
    {
        $postId = $_POST['postId'] ?? null;

        if (empty($postId)) {
            wp_send_json_error(['message' => 'No post id found for this request']);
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

    protected function checkGenerationStatus(int $generationId, int $postId): string
    {
        $client = new Api(Settings::get('api.api_key'));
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
