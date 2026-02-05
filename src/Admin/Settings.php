<?php

namespace VoiceThisText\VttForWordPress\Admin;

use VoiceThisText\VttForWordPress\Client\Api;
use Jeffreyvr\WPSettings\WPSettings;

class Settings
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'setup']);
    }

    public static string $optionName = 'vtt_for_wordpress';

    public static function get($key, $fallback = null)
    {
        $options = get_option(self::$optionName, []);

        $keys = explode('.', $key);

        foreach ($keys as $segment) {
            if (empty($options[$segment])) {
                return $fallback;
            }

            $options = $options[$segment];
        }

        return $options;
    }

    public function setup()
    {
        $settings = (new WPSettings(__('VTT for WordPress', 'vttforwordpress'), 'vtt-for-wordpress'))
            ->set_option_name(self::$optionName)
            ->set_menu_title('VoiceThisText')
            ->set_menu_parent_slug('options-general.php');

        $tab = $settings->add_tab(__('General', 'vttforwordpress'));

        $section = $tab->add_section('API')
            ->option_level();

        $section->add_option('text', [
            'name' => 'api_key',
            'label' => __('API Key', 'vttforwordpress'),
            'type' => 'password',
            'description' => __('You will find your API key in your VoiceThisText account.', 'vttforwordpress'),
        ]);

        $tab = $settings->add_tab(__('Player', 'vttforwordpress'))
            ->option_level();

        $section = $tab->add_section('Post')
            ->option_level();

        $section->add_option('select', [
            'name' => 'append_to_post',
            'label' => __('Append to post name', 'vttforwordpress'),
            'description' => __('Choose to automatically insert the player at the top or at the bottom of your post.', 'vttforwordpress'),
            'options' => [
                '' => 'Disabled',
                'top' => 'Top',
                'bottom' => 'Bottom'
            ]
        ]);

        $section = $tab->add_section('Audio Generation')
            ->option_level();

        $section->add_option('select', [
            'name' => 'provider_id',
            'label' => __('Provider', 'vttforwordpress'),
            'options' => function () {
                $apiKey = Settings::get('api.api_key');

                if (empty($apiKey)) {
                    return ['' => 'Please enter API key first'];
                }

                $response = (new Api($apiKey))->getProviders();

                if ($response->isError()) {
                    return ['' => 'Request error: ' . $response->getErrorMessage()];
                }

                if ($response->status() !== 200) {
                    return ['' => 'Could not fetch providers (status: ' . $response->status() . ')'];
                }

                $api = $response->json();

                if (empty($api)) {
                    return ['' => 'Empty response from API'];
                }

                $choices = ['' => 'Select a provider'];

                if (isset($api['data']) && is_array($api['data'])) {
                    foreach ($api['data'] as $provider) {
                        if (!$provider['is_active']) {
                            continue;
                        }
                        $label = sprintf('%s (%s)', $provider['name'], $provider['provider_label']);
                        $choices[$provider['id']] = $label;
                    }
                }

                return $choices;
            },
            'description' => __('Select the TTS provider to use for audio generation.', 'vttforwordpress'),
        ]);

        $section->add_option('select', [
            'name' => 'voice_id',
            'label' => __('Voice', 'vttforwordpress'),
            'options' => function () {
                $apiKey = Settings::get('api.api_key');
                $providerId = Settings::get('player.audio_generation.provider_id');

                if (empty($apiKey)) {
                    return ['' => 'Please enter API key first'];
                }

                if (empty($providerId)) {
                    return ['' => 'Please select a provider first'];
                }

                $response = (new Api($apiKey))->getProviderVoices($providerId);

                if ($response->isError()) {
                    return ['' => 'Request error: ' . $response->getErrorMessage()];
                }

                if ($response->status() !== 200) {
                    return ['' => 'Could not fetch voices (status: ' . $response->status() . ')'];
                }

                $api = $response->json();

                if (empty($api)) {
                    return ['' => 'Empty response from API'];
                }

                $choices = ['' => 'Select a voice'];

                if (isset($api['data']) && is_array($api['data'])) {
                    foreach ($api['data'] as $voice) {
                        $label = sprintf(
                            '%s (%s - %s)',
                            $voice['name'],
                            $voice['language_name'] ?? $voice['language'] ?? 'Unknown',
                            ucfirst($voice['gender'] ?? 'unknown')
                        );
                        $choices[$voice['id']] = $label;
                    }
                }

                return $choices;
            },
            'description' => __('Voice used to voice the content.', 'vttforwordpress'),
        ]);

        $section->add_option('select', [
            'name' => 'model_id',
            'label' => __('Model', 'vttforwordpress'),
            'options' => function () {
                $apiKey = Settings::get('api.api_key');
                $providerId = Settings::get('player.audio_generation.provider_id');

                if (empty($apiKey)) {
                    return ['' => 'Please enter API key first'];
                }

                if (empty($providerId)) {
                    return ['' => 'Please select a provider first'];
                }

                $response = (new Api($apiKey))->getProviderModels($providerId);

                if ($response->isError()) {
                    return ['' => 'Request error: ' . $response->getErrorMessage()];
                }

                if ($response->status() !== 200) {
                    return ['' => 'Could not fetch models (status: ' . $response->status() . ')'];
                }

                $api = $response->json();

                if (empty($api)) {
                    return ['' => 'Empty response from API'];
                }

                $choices = ['' => 'Use provider default'];

                if (isset($api['data']) && is_array($api['data'])) {
                    foreach ($api['data'] as $model) {
                        $choices[$model['id']] = $model['name'];
                    }
                }

                return $choices;
            },
            'description' => __('Optionally override the default model for the selected provider.', 'vttforwordpress'),
        ]);

        $section->add_option('checkbox', [
            'name' => 'generate_transcript',
            'label' => __('Generate Transcript', 'vttforwordpress'),
            'description' => __('Generate a synchronized transcript for the audio.', 'vttforwordpress'),
        ]);

        $section = $tab->add_section('Transcript')
            ->option_level();

        $section->add_option('checkbox', [
            'name' => 'enable_transcript_sync',
            'label' => __('Enable Transcript Sync', 'vttforwordpress'),
            'description' => __('Enable synchronized transcript highlighting on the post content.', 'vttforwordpress'),
        ]);

        $section->add_option('text', [
            'name' => 'target_selector',
            'label' => __('Target Selector', 'vttforwordpress'),
            'description' => __('CSS selector for the content to sync with transcript (e.g., .entry-content).', 'vttforwordpress'),
            'default' => '.entry-content',
        ]);

        $settings->make();
    }
}
