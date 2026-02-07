<?php

namespace VoiceThisText\VttForWordPress\Admin;

use VoiceThisText\VttForWordPress\Api\WebhookController;
use VoiceThisText\VttForWordPress\Client\Api;

class SettingsPage
{
    public const OPTION_NAME = 'vtt_for_wordpress';
    public const PAGE_SLUG = 'vtt-for-wordpress';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'addMenuPage']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_init', [$this, 'maybeMigrate']);
        add_action('update_option_' . self::OPTION_NAME, [$this, 'onOptionUpdate'], 10, 2);

        new AjaxHandler();
    }

    public static function get(string $key, mixed $fallback = null): mixed
    {
        $options = get_option(self::OPTION_NAME, []);
        return $options[$key] ?? $fallback;
    }

    public function addMenuPage(): void
    {
        add_options_page(
            __('VoiceThisText', 'vttforwordpress'),
            __('VoiceThisText', 'vttforwordpress'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    public function registerSettings(): void
    {
        register_setting(self::PAGE_SLUG, self::OPTION_NAME, [
            'sanitize_callback' => [$this, 'sanitize'],
        ]);
    }

    public function sanitize(array $input): array
    {
        $sanitized = get_option(self::OPTION_NAME, []);

        // Keep migration flag
        if (isset($sanitized['_migrated'])) {
            $input['_migrated'] = true;
        }

        // Text fields
        $textFields = ['api_key', 'content_selector', 'player_color', 'toggle_text', 'toggle_stop_text'];
        foreach ($textFields as $field) {
            if (isset($input[$field])) {
                $sanitized[$field] = sanitize_text_field($input[$field]);
            }
        }

        // Select fields (IDs)
        $selectFields = ['provider_id', 'voice_id', 'model_id', 'append_to_post', 'player_variant', 'player_theme', 'player_mode', 'toggle_variant', 'player_transcript'];
        foreach ($selectFields as $field) {
            $sanitized[$field] = isset($input[$field]) ? sanitize_text_field($input[$field]) : '';
        }

        // Checkboxes
        $checkboxFields = ['generate_transcript', 'enable_transcript_sync', 'show_download', 'show_volume', 'show_speed'];
        foreach ($checkboxFields as $field) {
            $sanitized[$field] = !empty($input[$field]) ? '1' : '';
        }

        // Post types (array of strings)
        if (isset($input['post_types']) && is_array($input['post_types'])) {
            $sanitized['post_types'] = array_map('sanitize_key', $input['post_types']);
        } else {
            $sanitized['post_types'] = ['post'];
        }

        return $sanitized;
    }

    /**
     * Handle option updates - register webhook when API key changes.
     */
    public function onOptionUpdate(array $oldValue, array $newValue): void
    {
        $oldApiKey = $oldValue['api_key'] ?? '';
        $newApiKey = $newValue['api_key'] ?? '';

        // API key was added or changed
        if ($newApiKey && $newApiKey !== $oldApiKey) {
            WebhookController::register();
        }

        // API key was removed
        if ($oldApiKey && !$newApiKey) {
            WebhookController::unregister();
        }
    }

    public function maybeMigrate(): void
    {
        $options = get_option(self::OPTION_NAME, []);

        // Migration from old nested structure (pre-0.1.1)
        if (!isset($options['_migrated']) && (isset($options['api']) || isset($options['player']))) {
            $migrated = ['_migrated' => true];

            // Map old nested paths to new flat keys
            $migrations = [
                'api_key' => ['api', 'api_key'],
                'append_to_post' => ['player', 'post', 'append_to_post'],
                'provider_id' => ['player', 'audio_generation', 'provider_id'],
                'voice_id' => ['player', 'audio_generation', 'voice_id'],
                'model_id' => ['player', 'audio_generation', 'model_id'],
                'generate_transcript' => ['player', 'audio_generation', 'generate_transcript'],
                'enable_transcript_sync' => ['player', 'transcript', 'enable_transcript_sync'],
                'content_selector' => ['player', 'transcript', 'target_selector'],
            ];

            foreach ($migrations as $newKey => $oldPath) {
                $value = $options;
                foreach ($oldPath as $segment) {
                    $value = $value[$segment] ?? null;
                    if ($value === null) {
                        break;
                    }
                }
                if ($value !== null) {
                    $migrated[$newKey] = $value;
                }
            }

            $options = $migrated;
        }

        // Migration to 0.2.0 - add defaults for new player settings
        if (!isset($options['_migrated_020'])) {
            $options['_migrated_020'] = true;
            $options['show_volume'] = $options['show_volume'] ?? '1';
            $options['show_speed'] = $options['show_speed'] ?? '1';
            $options['player_variant'] = $options['player_variant'] ?? 'default';
            $options['player_theme'] = $options['player_theme'] ?? 'auto';
            $options['player_mode'] = $options['player_mode'] ?? 'default';
            $options['toggle_variant'] = $options['toggle_variant'] ?? 'outline';
            $options['player_transcript'] = $options['player_transcript'] ?? 'false';

            update_option(self::OPTION_NAME, $options);
        }
    }

    public function renderPage(): void
    {
        $apiKey = self::get('api_key', '');
        $providerId = self::get('provider_id', '');
        $voiceId = self::get('voice_id', '');
        $modelId = self::get('model_id', '');
        $generateTranscript = self::get('generate_transcript', '');
        $enableTranscriptSync = self::get('enable_transcript_sync', '');
        $contentSelector = self::get('content_selector', '.entry-content');
        $appendToPost = self::get('append_to_post', '');
        $postTypes = self::get('post_types', ['post']);

        // Player settings
        $playerVariant = self::get('player_variant', 'default');
        $playerTheme = self::get('player_theme', 'auto');
        $playerColor = self::get('player_color', '');
        $playerMode = self::get('player_mode', 'default');
        $toggleText = self::get('toggle_text', '');
        $toggleStopText = self::get('toggle_stop_text', '');
        $toggleVariant = self::get('toggle_variant', 'outline');
        $showDownload = self::get('show_download', '');
        $showVolume = self::get('show_volume', '1');
        $showSpeed = self::get('show_speed', '1');
        $playerTranscript = self::get('player_transcript', 'false');

        $providers = $this->getProviders($apiKey);
        $voices = !empty($providerId) && !empty($apiKey) ? $this->getVoices($apiKey, $providerId) : [];
        $models = !empty($providerId) && !empty($apiKey) ? $this->getModels($apiKey, $providerId) : [];

        $nonce = wp_create_nonce('vtt_settings_nonce');
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <form method="post" action="options.php">
                <?php settings_fields(self::PAGE_SLUG); ?>

                <?php if (empty($apiKey)): ?>
                <div class="notice notice-info inline" style="margin: 15px 0;">
                    <p>
                        <?php printf(
                            __('Don\'t have an API key yet? <a href="%s" target="_blank">Create a free VoiceThisText account</a> to get started.', 'vttforwordpress'),
                            'https://voicethistext.com/register'
                        ); ?>
                    </p>
                </div>
                <?php endif; ?>

                <h2><?php esc_html_e('API', 'vttforwordpress'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="api_key"><?php esc_html_e('API Key', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <input type="password" name="<?php echo self::OPTION_NAME; ?>[api_key]" id="api_key" value="<?php echo esc_attr($apiKey); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('You will find your API key in your VoiceThisText account.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                </table>

                <h2><?php esc_html_e('Audio Generation', 'vttforwordpress'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="provider_id"><?php esc_html_e('Provider', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo self::OPTION_NAME; ?>[provider_id]" id="provider_id">
                                <option value=""><?php esc_html_e('Select a provider', 'vttforwordpress'); ?></option>
                                <?php foreach ($providers as $id => $label): ?>
                                    <option value="<?php echo esc_attr($id); ?>" <?php selected($providerId, $id); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php esc_html_e('Select the TTS provider to use for audio generation.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="model_id"><?php esc_html_e('Model', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo self::OPTION_NAME; ?>[model_id]" id="model_id">
                                <option value=""><?php esc_html_e('Use provider default', 'vttforwordpress'); ?></option>
                                <?php foreach ($models as $model): ?>
                                    <option value="<?php echo esc_attr($model['id']); ?>" <?php selected($modelId, $model['id']); ?>><?php echo esc_html($model['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span id="model_spinner" class="spinner" style="float: none; margin: 0 0 0 5px;"></span>
                            <p class="description"><?php esc_html_e('Optionally override the default model for the selected provider.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="voice_id"><?php esc_html_e('Voice', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo self::OPTION_NAME; ?>[voice_id]" id="voice_id">
                                <option value=""><?php esc_html_e('Select a voice', 'vttforwordpress'); ?></option>
                                <?php foreach ($voices as $voice): ?>
                                    <option value="<?php echo esc_attr($voice['id']); ?>" <?php selected($voiceId, $voice['id']); ?>><?php echo esc_html($voice['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span id="voice_spinner" class="spinner" style="float: none; margin: 0 0 0 5px;"></span>
                            <p class="description"><?php esc_html_e('Voice used to voice the content.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                </table>

                <h2><?php esc_html_e('Transcript', 'vttforwordpress'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Generate Transcript', 'vttforwordpress'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo self::OPTION_NAME; ?>[generate_transcript]" value="1" <?php checked($generateTranscript, '1'); ?>>
                                <?php esc_html_e('Generate a synchronized transcript for the audio.', 'vttforwordpress'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Enable Transcript Sync', 'vttforwordpress'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo self::OPTION_NAME; ?>[enable_transcript_sync]" value="1" <?php checked($enableTranscriptSync, '1'); ?>>
                                <?php esc_html_e('Enable synchronized transcript highlighting on the post content.', 'vttforwordpress'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="content_selector"><?php esc_html_e('Content Selector', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="<?php echo self::OPTION_NAME; ?>[content_selector]" id="content_selector" value="<?php echo esc_attr($contentSelector); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('CSS selector for the content to sync with transcript (e.g., .entry-content).', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                </table>

                <h2><?php esc_html_e('Display', 'vttforwordpress'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Post Types', 'vttforwordpress'); ?></th>
                        <td>
                            <fieldset>
                                <?php
                                $availablePostTypes = get_post_types(['public' => true], 'objects');
                                foreach ($availablePostTypes as $postType):
                                    if ($postType->name === 'attachment') continue;
                                ?>
                                    <label style="display: block; margin-bottom: 5px;">
                                        <input type="checkbox" name="<?php echo self::OPTION_NAME; ?>[post_types][]" value="<?php echo esc_attr($postType->name); ?>" <?php checked(in_array($postType->name, (array)$postTypes)); ?>>
                                        <?php echo esc_html($postType->labels->singular_name); ?>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                            <p class="description"><?php esc_html_e('Select which post types should have the VoiceThisText metabox.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="append_to_post"><?php esc_html_e('Player Position', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo self::OPTION_NAME; ?>[append_to_post]" id="append_to_post">
                                <option value="" <?php selected($appendToPost, ''); ?>><?php esc_html_e('Disabled', 'vttforwordpress'); ?></option>
                                <option value="top" <?php selected($appendToPost, 'top'); ?>><?php esc_html_e('Top', 'vttforwordpress'); ?></option>
                                <option value="bottom" <?php selected($appendToPost, 'bottom'); ?>><?php esc_html_e('Bottom', 'vttforwordpress'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Automatically insert the audio player at the top or bottom of your post.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                </table>

                <h2><?php esc_html_e('Player Settings', 'vttforwordpress'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="player_variant"><?php esc_html_e('Player Variant', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo self::OPTION_NAME; ?>[player_variant]" id="player_variant">
                                <option value="default" <?php selected($playerVariant, 'default'); ?>><?php esc_html_e('Default', 'vttforwordpress'); ?></option>
                                <option value="compact" <?php selected($playerVariant, 'compact'); ?>><?php esc_html_e('Compact', 'vttforwordpress'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Choose between a full-size or compact player.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="player_theme"><?php esc_html_e('Theme', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo self::OPTION_NAME; ?>[player_theme]" id="player_theme">
                                <option value="auto" <?php selected($playerTheme, 'auto'); ?>><?php esc_html_e('Auto (system preference)', 'vttforwordpress'); ?></option>
                                <option value="light" <?php selected($playerTheme, 'light'); ?>><?php esc_html_e('Light', 'vttforwordpress'); ?></option>
                                <option value="dark" <?php selected($playerTheme, 'dark'); ?>><?php esc_html_e('Dark', 'vttforwordpress'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="player_color"><?php esc_html_e('Accent Color', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="<?php echo self::OPTION_NAME; ?>[player_color]" id="player_color" value="<?php echo esc_attr($playerColor); ?>" class="regular-text" placeholder="#18181b">
                            <p class="description"><?php esc_html_e('Hex color for the player accent (e.g., #8b5cf6). Leave empty for default.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="player_transcript"><?php esc_html_e('Transcript Display', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo self::OPTION_NAME; ?>[player_transcript]" id="player_transcript">
                                <option value="false" <?php selected($playerTranscript, 'false'); ?>><?php esc_html_e('Hidden', 'vttforwordpress'); ?></option>
                                <option value="true" <?php selected($playerTranscript, 'true'); ?>><?php esc_html_e('Toggleable', 'vttforwordpress'); ?></option>
                                <option value="below" <?php selected($playerTranscript, 'below'); ?>><?php esc_html_e('Always visible below player', 'vttforwordpress'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('How to display the transcript in the player.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Player Controls', 'vttforwordpress'); ?></th>
                        <td>
                            <fieldset>
                                <label style="display: block; margin-bottom: 5px;">
                                    <input type="checkbox" name="<?php echo self::OPTION_NAME; ?>[show_volume]" value="1" <?php checked($showVolume, '1'); ?>>
                                    <?php esc_html_e('Show volume control', 'vttforwordpress'); ?>
                                </label>
                                <label style="display: block; margin-bottom: 5px;">
                                    <input type="checkbox" name="<?php echo self::OPTION_NAME; ?>[show_speed]" value="1" <?php checked($showSpeed, '1'); ?>>
                                    <?php esc_html_e('Show speed control', 'vttforwordpress'); ?>
                                </label>
                                <label style="display: block; margin-bottom: 5px;">
                                    <input type="checkbox" name="<?php echo self::OPTION_NAME; ?>[show_download]" value="1" <?php checked($showDownload, '1'); ?>>
                                    <?php esc_html_e('Show download button', 'vttforwordpress'); ?>
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="player_mode"><?php esc_html_e('Player Mode', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo self::OPTION_NAME; ?>[player_mode]" id="player_mode">
                                <option value="default" <?php selected($playerMode, 'default'); ?>><?php esc_html_e('Full Player', 'vttforwordpress'); ?></option>
                                <option value="toggle" <?php selected($playerMode, 'toggle'); ?>><?php esc_html_e('Toggle Button', 'vttforwordpress'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Toggle mode shows a button that expands into the player when clicked.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                    <tr class="toggle-mode-options" style="<?php echo $playerMode !== 'toggle' ? 'display: none;' : ''; ?>">
                        <th scope="row">
                            <label for="toggle_text"><?php esc_html_e('Toggle Button Text', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="<?php echo self::OPTION_NAME; ?>[toggle_text]" id="toggle_text" value="<?php echo esc_attr($toggleText); ?>" class="regular-text" placeholder="<?php esc_attr_e('Listen to this article', 'vttforwordpress'); ?>">
                            <p class="description"><?php esc_html_e('Text shown on the play button.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                    <tr class="toggle-mode-options" style="<?php echo $playerMode !== 'toggle' ? 'display: none;' : ''; ?>">
                        <th scope="row">
                            <label for="toggle_stop_text"><?php esc_html_e('Toggle Stop Text', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="<?php echo self::OPTION_NAME; ?>[toggle_stop_text]" id="toggle_stop_text" value="<?php echo esc_attr($toggleStopText); ?>" class="regular-text" placeholder="<?php esc_attr_e('Stop listening', 'vttforwordpress'); ?>">
                            <p class="description"><?php esc_html_e('Text shown when audio is playing.', 'vttforwordpress'); ?></p>
                        </td>
                    </tr>
                    <tr class="toggle-mode-options" style="<?php echo $playerMode !== 'toggle' ? 'display: none;' : ''; ?>">
                        <th scope="row">
                            <label for="toggle_variant"><?php esc_html_e('Toggle Button Style', 'vttforwordpress'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo self::OPTION_NAME; ?>[toggle_variant]" id="toggle_variant">
                                <option value="outline" <?php selected($toggleVariant, 'outline'); ?>><?php esc_html_e('Outline (subtle)', 'vttforwordpress'); ?></option>
                                <option value="solid" <?php selected($toggleVariant, 'solid'); ?>><?php esc_html_e('Solid (bold)', 'vttforwordpress'); ?></option>
                            </select>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>
        </div>

        <script>
        (function() {
            const providerSelect = document.getElementById('provider_id');
            const modelSelect = document.getElementById('model_id');
            const voiceSelect = document.getElementById('voice_id');
            const modelSpinner = document.getElementById('model_spinner');
            const voiceSpinner = document.getElementById('voice_spinner');
            const playerModeSelect = document.getElementById('player_mode');
            const toggleModeOptions = document.querySelectorAll('.toggle-mode-options');
            const nonce = <?php echo json_encode($nonce); ?>;

            // Toggle mode options visibility
            playerModeSelect.addEventListener('change', function() {
                const isToggle = this.value === 'toggle';
                toggleModeOptions.forEach(row => {
                    row.style.display = isToggle ? '' : 'none';
                });
            });

            providerSelect.addEventListener('change', async function() {
                const providerId = this.value;

                // Reset selects
                modelSelect.innerHTML = '<option value=""><?php echo esc_js(__('Use provider default', 'vttforwordpress')); ?></option>';
                voiceSelect.innerHTML = '<option value=""><?php echo esc_js(__('Select a voice', 'vttforwordpress')); ?></option>';

                if (!providerId) {
                    modelSelect.disabled = true;
                    voiceSelect.disabled = true;
                    return;
                }

                // Show spinners
                modelSpinner.classList.add('is-active');
                voiceSpinner.classList.add('is-active');
                modelSelect.disabled = true;
                voiceSelect.disabled = true;

                try {
                    const [voices, models] = await Promise.all([
                        fetchData('vtt_get_provider_voices', providerId),
                        fetchData('vtt_get_provider_models', providerId)
                    ]);

                    // Populate models
                    models.forEach(model => {
                        const option = document.createElement('option');
                        option.value = model.id;
                        option.textContent = model.label;
                        modelSelect.appendChild(option);
                    });

                    // Populate voices
                    voices.forEach(voice => {
                        const option = document.createElement('option');
                        option.value = voice.id;
                        option.textContent = voice.label;
                        voiceSelect.appendChild(option);
                    });

                    modelSelect.disabled = false;
                    voiceSelect.disabled = false;
                } catch (error) {
                    console.error('Error fetching provider data:', error);
                }

                // Hide spinners
                modelSpinner.classList.remove('is-active');
                voiceSpinner.classList.remove('is-active');
            });

            async function fetchData(action, providerId) {
                const formData = new FormData();
                formData.append('action', action);
                formData.append('provider_id', providerId);
                formData.append('nonce', nonce);

                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    return action.includes('voices') ? data.data.voices : data.data.models;
                }
                return [];
            }
        })();
        </script>
        <?php
    }

    private function getProviders(?string $apiKey): array
    {
        if (empty($apiKey)) {
            return [];
        }

        $response = (new Api($apiKey))->getProviders();

        if ($response->isError() || $response->status() !== 200) {
            return [];
        }

        $api = $response->json();
        $providers = [];

        if (isset($api['data']) && is_array($api['data'])) {
            foreach ($api['data'] as $provider) {
                if (!$provider['is_active']) {
                    continue;
                }
                $providers[$provider['id']] = sprintf('%s (%s)', $provider['name'], $provider['provider_label']);
            }
        }

        return $providers;
    }

    private function getVoices(string $apiKey, string $providerId): array
    {
        $response = (new Api($apiKey))->getProviderVoices($providerId);

        if ($response->isError() || $response->status() !== 200) {
            return [];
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

        return $voices;
    }

    private function getModels(string $apiKey, string $providerId): array
    {
        $response = (new Api($apiKey))->getProviderModels($providerId);

        if ($response->isError() || $response->status() !== 200) {
            return [];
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

        return $models;
    }
}
