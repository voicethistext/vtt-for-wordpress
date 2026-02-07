<?php

namespace VoiceThisText\VttForWordPress\Api;

use VoiceThisText\VttForWordPress\Admin\SettingsPage;

class WebhookController
{
    private const OPTION_WEBHOOK_SECRET = 'vtt_webhook_secret';
    private const OPTION_WEBHOOK_ID = 'vtt_webhook_id';

    public function __construct()
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
        add_action('admin_init', [$this, 'maybeRegisterWebhook']);
    }

    /**
     * Auto-register webhook if API key exists but webhook isn't registered.
     * Handles existing installs upgrading to webhook support.
     */
    public function maybeRegisterWebhook(): void
    {
        $apiKey = SettingsPage::get('api_key');
        $webhookSecret = get_option(self::OPTION_WEBHOOK_SECRET);

        // API key exists but no webhook registered yet
        if ($apiKey && !$webhookSecret) {
            self::register();
        }
    }

    /**
     * Register the webhook REST route.
     */
    public function registerRoutes(): void
    {
        register_rest_route('vtt/v1', '/webhook', [
            'methods' => 'POST',
            'callback' => [$this, 'handleWebhook'],
            'permission_callback' => [$this, 'verifySignature'],
        ]);
    }

    /**
     * Verify the webhook signature.
     */
    public function verifySignature(\WP_REST_Request $request): bool
    {
        $signature = $request->get_header('X-VTT-Signature');

        if (empty($signature)) {
            return false;
        }

        $secret = get_option(self::OPTION_WEBHOOK_SECRET);

        if (empty($secret)) {
            return false;
        }

        $payload = $request->get_body();
        $expected = 'sha256=' . hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Handle incoming webhook events.
     */
    public function handleWebhook(\WP_REST_Request $request): \WP_REST_Response
    {
        $event = $request->get_param('event');
        $data = $request->get_param('data');

        if (empty($event) || empty($data) || empty($data['id'])) {
            return new \WP_REST_Response(['error' => 'Invalid payload'], 400);
        }

        $generationId = sanitize_text_field($data['id']);

        // Find post by generation ID
        $post = $this->findPostByGenerationId($generationId);

        if (!$post) {
            // Generation ID not found in this site - that's okay, return success
            return new \WP_REST_Response(['success' => true, 'message' => 'Generation not found'], 200);
        }

        switch ($event) {
            case 'audio-generation.completed':
                $this->handleCompleted($post->ID, $data);
                break;

            case 'audio-generation.failed':
                $this->handleFailed($post->ID, $data);
                break;

            case 'audio-generation.deleted':
                $this->handleDeleted($post->ID);
                break;

            default:
                // Unknown event, ignore but return success
                break;
        }

        return new \WP_REST_Response(['success' => true], 200);
    }

    /**
     * Find a post by its generation ID.
     */
    private function findPostByGenerationId(string $generationId): ?\WP_Post
    {
        $posts = get_posts([
            'post_type' => 'any',
            'post_status' => 'any',
            'meta_key' => '_vtt_generation_id',
            'meta_value' => $generationId,
            'posts_per_page' => 1,
            'fields' => 'all',
        ]);

        return $posts[0] ?? null;
    }

    /**
     * Handle generation completed event.
     */
    private function handleCompleted(int $postId, array $data): void
    {
        update_post_meta($postId, '_vtt_generation_status', 'completed');
        delete_post_meta($postId, '_vtt_generation_started_at');
        delete_post_meta($postId, '_vtt_error');
    }

    /**
     * Handle generation failed event.
     */
    private function handleFailed(int $postId, array $data): void
    {
        update_post_meta($postId, '_vtt_generation_status', 'failed');
        delete_post_meta($postId, '_vtt_generation_started_at');

        if (!empty($data['error'])) {
            update_post_meta($postId, '_vtt_error', sanitize_text_field($data['error']));
        }
    }

    /**
     * Handle generation deleted event.
     */
    private function handleDeleted(int $postId): void
    {
        delete_post_meta($postId, '_vtt_generation_id');
        delete_post_meta($postId, '_vtt_generation_status');
        delete_post_meta($postId, '_vtt_audio_generated_at');
        delete_post_meta($postId, '_vtt_audio_regenerated_at');
        delete_post_meta($postId, '_vtt_generation_started_at');
        delete_post_meta($postId, '_vtt_content_hash');
        delete_post_meta($postId, '_vtt_error');
    }

    /**
     * Register webhook with the API.
     * Called when API key is saved.
     */
    public static function register(): bool
    {
        $apiKey = SettingsPage::get('api_key');

        if (empty($apiKey)) {
            return false;
        }

        $webhookUrl = rest_url('vtt/v1/webhook');

        // Don't register for non-HTTPS sites in production
        // Allow local development environments
        $isLocalDev = strpos($webhookUrl, 'localhost') !== false
            || strpos($webhookUrl, '127.0.0.1') !== false
            || strpos($webhookUrl, '.test') !== false
            || strpos($webhookUrl, '.local') !== false
            || defined('WP_LOCAL_DEV');

        if (!is_ssl() && !$isLocalDev) {
            return false;
        }

        $client = new \VoiceThisText\VttForWordPress\Client\Api($apiKey);

        $response = $client->post('webhook-subscriptions', [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode([
                'url' => $webhookUrl,
                'events' => [
                    'audio-generation.completed',
                    'audio-generation.failed',
                    'audio-generation.deleted',
                ],
            ]),
        ]);

        if ($response->isError() || !in_array($response->status(), [200, 201])) {
            return false;
        }

        $data = $response->json();

        if (!empty($data['data']['id'])) {
            update_option(self::OPTION_WEBHOOK_ID, $data['data']['id']);
        }

        if (!empty($data['data']['secret'])) {
            update_option(self::OPTION_WEBHOOK_SECRET, $data['data']['secret']);
        }

        return true;
    }

    /**
     * Unregister webhook with the API.
     * Called when API key is removed or plugin is deactivated.
     */
    public static function unregister(): void
    {
        $webhookId = get_option(self::OPTION_WEBHOOK_ID);
        $apiKey = SettingsPage::get('api_key');

        if (!empty($webhookId) && !empty($apiKey)) {
            $client = new \VoiceThisText\VttForWordPress\Client\Api($apiKey);
            $client->delete('webhook-subscriptions/' . $webhookId);
        }

        delete_option(self::OPTION_WEBHOOK_ID);
        delete_option(self::OPTION_WEBHOOK_SECRET);
    }
}
