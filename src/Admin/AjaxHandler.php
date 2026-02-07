<?php

namespace VoiceThisText\VttForWordPress\Admin;

use VoiceThisText\VttForWordPress\Client\Api;

class AjaxHandler
{
    public function __construct()
    {
        add_action('wp_ajax_vtt_get_provider_voices', [$this, 'getProviderVoices']);
        add_action('wp_ajax_vtt_get_provider_models', [$this, 'getProviderModels']);
    }

    public function getProviderVoices(): void
    {
        check_ajax_referer('vtt_settings_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        $providerId = sanitize_text_field($_POST['provider_id'] ?? '');
        $apiKey = SettingsPage::get('api_key');

        if (empty($apiKey)) {
            wp_send_json_error(['message' => 'API key not configured']);
        }

        if (empty($providerId)) {
            wp_send_json_success(['voices' => []]);
        }

        $response = (new Api($apiKey))->getProviderVoices($providerId);

        if ($response->isError()) {
            wp_send_json_error(['message' => 'Request error: ' . $response->getErrorMessage()]);
        }

        if ($response->status() !== 200) {
            wp_send_json_error(['message' => 'Could not fetch voices (status: ' . $response->status() . ')']);
        }

        $api = $response->json();
        $voices = [];

        if (isset($api['data']) && is_array($api['data'])) {
            foreach ($api['data'] as $voice) {
                $voices[] = [
                    'id' => $voice['id'],
                    'label' => sprintf(
                        '%s (%s - %s)',
                        $voice['name'],
                        $voice['language_name'] ?? $voice['language'] ?? 'Unknown',
                        ucfirst($voice['gender'] ?? 'unknown')
                    ),
                ];
            }
        }

        wp_send_json_success(['voices' => $voices]);
    }

    public function getProviderModels(): void
    {
        check_ajax_referer('vtt_settings_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        $providerId = sanitize_text_field($_POST['provider_id'] ?? '');
        $apiKey = SettingsPage::get('api_key');

        if (empty($apiKey)) {
            wp_send_json_error(['message' => 'API key not configured']);
        }

        if (empty($providerId)) {
            wp_send_json_success(['models' => []]);
        }

        $response = (new Api($apiKey))->getProviderModels($providerId);

        if ($response->isError()) {
            wp_send_json_error(['message' => 'Request error: ' . $response->getErrorMessage()]);
        }

        if ($response->status() !== 200) {
            wp_send_json_error(['message' => 'Could not fetch models (status: ' . $response->status() . ')']);
        }

        $api = $response->json();
        $models = [];

        if (isset($api['data']) && is_array($api['data'])) {
            foreach ($api['data'] as $model) {
                $models[] = [
                    'id' => $model['id'],
                    'label' => $model['name'],
                ];
            }
        }

        wp_send_json_success(['models' => $models]);
    }
}
