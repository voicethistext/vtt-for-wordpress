<?php

namespace VoiceThisText\VttForWordPress\Admin;

use VoiceThisText\VttForWordPress\Client\Api;

class AjaxHandler
{
    public function __construct()
    {
        add_action('wp_ajax_vtt_get_provider_voices', [$this, 'getProviderVoices']);
        add_action('wp_ajax_vtt_get_provider_models', [$this, 'getProviderModels']);
        add_action('wp_ajax_vtt_create_project', [$this, 'createProject']);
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

    public function createProject(): void
    {
        check_ajax_referer('vtt_settings_nonce', 'nonce');

        if (! current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        $apiKey = SettingsPage::get('api_key');

        if (empty($apiKey)) {
            wp_send_json_error(['message' => __('API key not configured', 'voicethistext')]);
        }

        $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $url = esc_url_raw(wp_unslash($_POST['url'] ?? ''));

        if ($name === '') {
            $name = get_bloginfo('name') ?: 'WordPress';
        }

        if ($url === '') {
            $url = home_url('/');
        }

        $response = (new Api($apiKey))->createProject([
            'name' => $name,
            'url' => $url,
        ]);

        if ($response->isError()) {
            wp_send_json_error(['message' => 'Request error: ' . $response->getErrorMessage()]);
        }

        if ($response->status() === 422) {
            $data = $response->json();
            $message = $data['message'] ?? __('Could not create project.', 'voicethistext');
            $errors = $data['errors'] ?? [];

            if (! empty($errors['name']) && is_array($errors['name'])) {
                $message = implode(' ', array_map('strval', $errors['name']));
            }

            wp_send_json_error(['message' => $message]);
        }

        if (! in_array($response->status(), [200, 201], true)) {
            wp_send_json_error([
                'message' => sprintf(
                    /* translators: %d: HTTP status code */
                    __('Could not create project (status: %d)', 'voicethistext'),
                    (int) $response->status()
                ),
            ]);
        }

        $api = $response->json();
        $project = $api['data'] ?? $api;

        if (empty($project['id'])) {
            wp_send_json_error(['message' => __('Invalid project response from API.', 'voicethistext')]);
        }

        // Persist selection immediately so generate jobs pick it up without an extra save.
        $options = get_option(SettingsPage::OPTION_NAME, []);
        if (! is_array($options)) {
            $options = [];
        }
        $options['project_id'] = sanitize_text_field($project['id']);
        update_option(SettingsPage::OPTION_NAME, $options);

        \VoiceThisText\VttForWordPress\Helpers\ProjectAssignment::clearDeletedProjectNotice();

        wp_send_json_success([
            'project' => [
                'id' => $project['id'],
                'name' => $project['name'] ?? $name,
                'url' => $project['url'] ?? $url,
            ],
        ]);
    }
}
