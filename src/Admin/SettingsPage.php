<?php

namespace VoiceThisText\VttForWordPress\Admin;

use VoiceThisText\VttForWordPress\Api\WebhookController;
use VoiceThisText\VttForWordPress\Client\Api;
use VoiceThisText\VttForWordPress\Helpers\ProjectAssignment;

if (!defined('ABSPATH')) {
    exit;
}

class SettingsPage
{
    public const OPTION_NAME = 'vtt_for_wordpress';
    public const PAGE_SLUG = 'vtt-for-wordpress';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'addMenuPage']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueSettingsAssets']);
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
            __('VoiceThisText', 'voicethistext'),
            __('VoiceThisText', 'voicethistext'),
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
        $advancedSettingsSubmitted = isset($input['_vtt_advanced_settings_submitted']) && $input['_vtt_advanced_settings_submitted'] === '1';

        // Text fields
        $textFields = ['api_key', 'content_selector', 'player_color', 'toggle_text', 'toggle_stop_text'];
        foreach ($textFields as $field) {
            if (isset($input[$field])) {
                $sanitized[$field] = sanitize_text_field($input[$field]);
            }
        }

        // Select fields (IDs)
        $selectFields = ['provider_id', 'voice_id', 'model_id', 'project_id', 'append_to_post', 'player_variant', 'player_theme', 'player_mode', 'toggle_variant', 'player_transcript'];
        foreach ($selectFields as $field) {
            if (!$advancedSettingsSubmitted && !isset($input[$field])) {
                continue;
            }

            $sanitized[$field] = isset($input[$field]) ? sanitize_text_field($input[$field]) : '';
        }

        // Selecting any project (or clearing via save) dismisses the deleted-project notice.
        if ($advancedSettingsSubmitted || isset($input['project_id'])) {
            ProjectAssignment::clearDeletedProjectNotice();
        }

        // Checkboxes
        $checkboxFields = ['generate_transcript', 'enable_transcript_sync', 'show_download', 'show_volume', 'show_speed'];
        foreach ($checkboxFields as $field) {
            if (!$advancedSettingsSubmitted && !isset($input[$field])) {
                continue;
            }

            $sanitized[$field] = !empty($input[$field]) ? '1' : '';
        }

        // Post types (array of strings)
        if (isset($input['post_types']) && is_array($input['post_types'])) {
            $sanitized['post_types'] = array_map('sanitize_key', $input['post_types']);
        } elseif ($advancedSettingsSubmitted) {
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

    public function renderPage(): void
    {
        $apiKey = self::get('api_key', '');
        $providerId = self::get('provider_id', '');
        $voiceId = self::get('voice_id', '');
        $modelId = self::get('model_id', '');
        $projectId = self::get('project_id', '');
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

        $providerResult = $this->getProviders($apiKey);
        $providers = $providerResult['providers'];
        $apiKeyError = $providerResult['error'];
        $voices = !empty($providerId) && !empty($apiKey) ? $this->getVoices($apiKey, $providerId) : [];
        $models = !empty($providerId) && !empty($apiKey) ? $this->getModels($apiKey, $providerId) : [];
        $projectsResult = ! empty($apiKey)
            ? $this->getProjects($apiKey)
            : ['projects' => [], 'loaded' => false];
        $projects = $projectsResult['projects'];

        // Stored project was deleted in the app — clear it only when the list loaded successfully.
        $projectMissing = false;
        if (
            $projectId !== ''
            && $projectsResult['loaded']
            && ! array_key_exists($projectId, $projects)
        ) {
            $projectMissing = true;
            ProjectAssignment::clearAndFlagNotice();
            $projectId = '';
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <form method="post" action="options.php">
                <?php settings_fields(self::PAGE_SLUG); ?>

                <?php if (empty($apiKey)): ?>
                <div class="notice notice-info inline" style="margin: 15px 0;">
                    <p>
                        <?php
                        /* translators: %s: registration URL */
                        $registerMessage = sprintf(
                            __('Don\'t have an API key yet? <a href="%s" target="_blank">Create a free VoiceThisText account</a> to get started.', 'voicethistext'),
                            esc_url('https://voicethistext.com/register')
                        );

                        echo wp_kses_post($registerMessage);
                        ?>
                    </p>
                    <p><?php esc_html_e('Enter and save your API key to unlock all plugin settings.', 'voicethistext'); ?></p>
                </div>
                <?php endif; ?>

                <?php if (!empty($apiKeyError)): ?>
                <div class="notice notice-error inline" style="margin: 15px 0;">
                    <p><?php echo esc_html($apiKeyError); ?></p>
                </div>
                <?php endif; ?>

                <h2><?php esc_html_e('API', 'voicethistext'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="api_key"><?php esc_html_e('API Key', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <input type="password" name="<?php echo esc_attr(self::OPTION_NAME); ?>[api_key]" id="api_key" value="<?php echo esc_attr($apiKey); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('You will find your API key in your VoiceThisText account.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                    <?php if (! empty($apiKey)): ?>
                    <tr>
                        <th scope="row">
                            <label for="project_id"><?php esc_html_e('Project', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[project_id]" id="project_id">
                                <option value=""><?php esc_html_e('None', 'voicethistext'); ?></option>
                                <?php foreach ($projects as $id => $label): ?>
                                    <option value="<?php echo esc_attr($id); ?>" <?php selected($projectId, $id); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="button" id="vtt-create-project" style="margin-left: 4px;">
                                <?php esc_html_e('Create project for this site', 'voicethistext'); ?>
                            </button>
                            <span id="project_spinner" class="spinner" style="float: none; margin: 0 0 0 5px;"></span>
                            <p class="description" id="vtt-project-feedback" hidden style="display: none; margin-top: 8px;"></p>
                            <p class="description">
                                <?php esc_html_e('Optional. Attribute all audio generated from this site to a VoiceThisText project. Leave as None if you do not use projects.', 'voicethistext'); ?>
                            </p>
                            <?php if ($projectMissing): ?>
                                <p class="description" style="color: #b32d2e;">
                                    <?php esc_html_e('The previously selected project is no longer available and was cleared. Select or create a project to continue attributing generations.', 'voicethistext'); ?>
                                </p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </table>

                <?php if (!empty($apiKey)): ?>
                <input type="hidden" name="<?php echo esc_attr(self::OPTION_NAME); ?>[_vtt_advanced_settings_submitted]" value="1">

                <h2><?php esc_html_e('Audio Generation', 'voicethistext'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="provider_id"><?php esc_html_e('Provider', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[provider_id]" id="provider_id">
                                <option value=""><?php esc_html_e('Select a provider', 'voicethistext'); ?></option>
                                <?php foreach ($providers as $id => $label): ?>
                                    <option value="<?php echo esc_attr($id); ?>" <?php selected($providerId, $id); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php esc_html_e('Select the TTS provider to use for audio generation.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="model_id"><?php esc_html_e('Model', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[model_id]" id="model_id">
                                <option value=""><?php esc_html_e('Use provider default', 'voicethistext'); ?></option>
                                <?php foreach ($models as $model): ?>
                                    <option value="<?php echo esc_attr($model['id']); ?>" <?php selected($modelId, $model['id']); ?>><?php echo esc_html($model['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span id="model_spinner" class="spinner" style="float: none; margin: 0 0 0 5px;"></span>
                            <p class="description"><?php esc_html_e('Optionally override the default model for the selected provider.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="voice_id"><?php esc_html_e('Voice', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[voice_id]" id="voice_id">
                                <option value=""><?php esc_html_e('Select a voice', 'voicethistext'); ?></option>
                                <?php foreach ($voices as $voice): ?>
                                    <option value="<?php echo esc_attr($voice['id']); ?>" <?php selected($voiceId, $voice['id']); ?>><?php echo esc_html($voice['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span id="voice_spinner" class="spinner" style="float: none; margin: 0 0 0 5px;"></span>
                            <p class="description"><?php esc_html_e('Voice used to voice the content.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                </table>

                <h2><?php esc_html_e('Transcript', 'voicethistext'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Generate Transcript', 'voicethistext'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(self::OPTION_NAME); ?>[generate_transcript]" value="1" <?php checked($generateTranscript, '1'); ?>>
                                <?php esc_html_e('Generate a synchronized transcript for the audio.', 'voicethistext'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Enable Transcript Sync', 'voicethistext'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(self::OPTION_NAME); ?>[enable_transcript_sync]" value="1" <?php checked($enableTranscriptSync, '1'); ?>>
                                <?php esc_html_e('Enable synchronized transcript highlighting on the post content.', 'voicethistext'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="content_selector"><?php esc_html_e('Content Selector', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="<?php echo esc_attr(self::OPTION_NAME); ?>[content_selector]" id="content_selector" value="<?php echo esc_attr($contentSelector); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e('CSS selector for the content to sync with transcript (e.g., .entry-content).', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                </table>

                <h2><?php esc_html_e('Display', 'voicethistext'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Post Types', 'voicethistext'); ?></th>
                        <td>
                            <fieldset>
                                <?php
                                $availablePostTypes = get_post_types(['public' => true], 'objects');
                                foreach ($availablePostTypes as $postType):
                                    if ($postType->name === 'attachment') continue;
                                ?>
                                    <label style="display: block; margin-bottom: 5px;">
                                        <input type="checkbox" name="<?php echo esc_attr(self::OPTION_NAME); ?>[post_types][]" value="<?php echo esc_attr($postType->name); ?>" <?php checked(in_array($postType->name, (array)$postTypes)); ?>>
                                        <?php echo esc_html($postType->labels->singular_name); ?>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                            <p class="description"><?php esc_html_e('Select which post types should have the VoiceThisText metabox.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="append_to_post"><?php esc_html_e('Player Position', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[append_to_post]" id="append_to_post">
                                <option value="" <?php selected($appendToPost, ''); ?>><?php esc_html_e('Disabled', 'voicethistext'); ?></option>
                                <option value="top" <?php selected($appendToPost, 'top'); ?>><?php esc_html_e('Top', 'voicethistext'); ?></option>
                                <option value="bottom" <?php selected($appendToPost, 'bottom'); ?>><?php esc_html_e('Bottom', 'voicethistext'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Automatically insert the audio player at the top or bottom of your post.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                </table>

                <h2><?php esc_html_e('Player Settings', 'voicethistext'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="player_variant"><?php esc_html_e('Player Variant', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[player_variant]" id="player_variant">
                                <option value="default" <?php selected($playerVariant, 'default'); ?>><?php esc_html_e('Default', 'voicethistext'); ?></option>
                                <option value="compact" <?php selected($playerVariant, 'compact'); ?>><?php esc_html_e('Compact', 'voicethistext'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Choose between a full-size or compact player.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="player_theme"><?php esc_html_e('Theme', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[player_theme]" id="player_theme">
                                <option value="auto" <?php selected($playerTheme, 'auto'); ?>><?php esc_html_e('Auto (system preference)', 'voicethistext'); ?></option>
                                <option value="light" <?php selected($playerTheme, 'light'); ?>><?php esc_html_e('Light', 'voicethistext'); ?></option>
                                <option value="dark" <?php selected($playerTheme, 'dark'); ?>><?php esc_html_e('Dark', 'voicethistext'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="player_color"><?php esc_html_e('Accent Color', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="<?php echo esc_attr(self::OPTION_NAME); ?>[player_color]" id="player_color" value="<?php echo esc_attr($playerColor); ?>" class="regular-text" placeholder="#18181b">
                            <p class="description"><?php esc_html_e('Hex color for the player accent (e.g., #8b5cf6). Leave empty for default.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="player_transcript"><?php esc_html_e('Transcript Display', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[player_transcript]" id="player_transcript">
                                <option value="false" <?php selected($playerTranscript, 'false'); ?>><?php esc_html_e('Hidden', 'voicethistext'); ?></option>
                                <option value="true" <?php selected($playerTranscript, 'true'); ?>><?php esc_html_e('Toggleable', 'voicethistext'); ?></option>
                                <option value="below" <?php selected($playerTranscript, 'below'); ?>><?php esc_html_e('Always visible below player', 'voicethistext'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('How to display the transcript in the player.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Player Controls', 'voicethistext'); ?></th>
                        <td>
                            <fieldset>
                                <label style="display: block; margin-bottom: 5px;">
                                    <input type="checkbox" name="<?php echo esc_attr(self::OPTION_NAME); ?>[show_volume]" value="1" <?php checked($showVolume, '1'); ?>>
                                    <?php esc_html_e('Show volume control', 'voicethistext'); ?>
                                </label>
                                <label style="display: block; margin-bottom: 5px;">
                                    <input type="checkbox" name="<?php echo esc_attr(self::OPTION_NAME); ?>[show_speed]" value="1" <?php checked($showSpeed, '1'); ?>>
                                    <?php esc_html_e('Show speed control', 'voicethistext'); ?>
                                </label>
                                <label style="display: block; margin-bottom: 5px;">
                                    <input type="checkbox" name="<?php echo esc_attr(self::OPTION_NAME); ?>[show_download]" value="1" <?php checked($showDownload, '1'); ?>>
                                    <?php esc_html_e('Show download button', 'voicethistext'); ?>
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="player_mode"><?php esc_html_e('Player Mode', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[player_mode]" id="player_mode">
                                <option value="default" <?php selected($playerMode, 'default'); ?>><?php esc_html_e('Full Player', 'voicethistext'); ?></option>
                                <option value="toggle" <?php selected($playerMode, 'toggle'); ?>><?php esc_html_e('Toggle Button', 'voicethistext'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Toggle mode shows a button that expands into the player when clicked.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                    <tr class="toggle-mode-options" style="<?php echo $playerMode !== 'toggle' ? 'display: none;' : ''; ?>">
                        <th scope="row">
                            <label for="toggle_text"><?php esc_html_e('Toggle Button Text', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="<?php echo esc_attr(self::OPTION_NAME); ?>[toggle_text]" id="toggle_text" value="<?php echo esc_attr($toggleText); ?>" class="regular-text" placeholder="<?php esc_attr_e('Listen to this article', 'voicethistext'); ?>">
                            <p class="description"><?php esc_html_e('Text shown on the play button.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                    <tr class="toggle-mode-options" style="<?php echo $playerMode !== 'toggle' ? 'display: none;' : ''; ?>">
                        <th scope="row">
                            <label for="toggle_stop_text"><?php esc_html_e('Toggle Stop Text', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="<?php echo esc_attr(self::OPTION_NAME); ?>[toggle_stop_text]" id="toggle_stop_text" value="<?php echo esc_attr($toggleStopText); ?>" class="regular-text" placeholder="<?php esc_attr_e('Stop listening', 'voicethistext'); ?>">
                            <p class="description"><?php esc_html_e('Text shown when audio is playing.', 'voicethistext'); ?></p>
                        </td>
                    </tr>
                    <tr class="toggle-mode-options" style="<?php echo $playerMode !== 'toggle' ? 'display: none;' : ''; ?>">
                        <th scope="row">
                            <label for="toggle_variant"><?php esc_html_e('Toggle Button Style', 'voicethistext'); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[toggle_variant]" id="toggle_variant">
                                <option value="outline" <?php selected($toggleVariant, 'outline'); ?>><?php esc_html_e('Outline (subtle)', 'voicethistext'); ?></option>
                                <option value="solid" <?php selected($toggleVariant, 'solid'); ?>><?php esc_html_e('Solid (bold)', 'voicethistext'); ?></option>
                            </select>
                        </td>
                    </tr>
                </table>
                <?php endif; ?>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function enqueueSettingsAssets(string $hook): void
    {
        if ($hook !== 'settings_page_' . self::PAGE_SLUG) {
            return;
        }

        wp_enqueue_script(
            'vtt-settings',
            plugin_dir_url(VTTFORWORDPRESS_PLUGIN_FILE) . 'assets/js/settings.js',
            [],
            VTTFORWORDPRESS_PLUGIN_VERSION,
            true
        );

        wp_localize_script('vtt-settings', 'vttSettings', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('vtt_settings_nonce'),
            'siteName' => get_bloginfo('name') ?: 'WordPress',
            'siteUrl' => home_url('/'),
            'i18n' => [
                'useProviderDefault' => __('Use provider default', 'voicethistext'),
                'selectVoice' => __('Select a voice', 'voicethistext'),
                'createProjectError' => __('Could not create project.', 'voicethistext'),
                'createProjectSuccess' => __('Project created and selected. Save settings if you changed other options.', 'voicethistext'),
                'creatingProject' => __('Creating…', 'voicethistext'),
                'createProjectButton' => __('Create project for this site', 'voicethistext'),
            ],
        ]);
    }

    private function getProviders(?string $apiKey): array
    {
        if (empty($apiKey)) {
            return [
                'providers' => [],
                'error' => null,
            ];
        }

        $response = (new Api($apiKey))->getProviders();

        if ($response->isError()) {
            return [
                'providers' => [],
                'error' => $response->getErrorMessage() ?: __('Unable to validate API key. Please try again.', 'voicethistext'),
            ];
        }

        if ($response->status() !== 200) {
            $status = $response->status();
            if ($status === 401 || $status === 403) {
                $message = __('Invalid API key. Please check your API key and save again.', 'voicethistext');
            } else {
                $message = sprintf(
                    __('Unable to load providers (HTTP %d). Please verify your API key.', 'voicethistext'),
                    $status
                );
            }

            return [
                'providers' => [],
                'error' => $message,
            ];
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

        return [
            'providers' => $providers,
            'error' => null,
        ];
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

    /**
     * @return array{projects: array<string, string>, loaded: bool}
     */
    private function getProjects(string $apiKey): array
    {
        $response = (new Api($apiKey))->getProjects();

        if ($response->isError() || $response->status() !== 200) {
            return [
                'projects' => [],
                'loaded' => false,
            ];
        }

        $api = $response->json();
        $projects = [];

        if (isset($api['data']) && is_array($api['data'])) {
            foreach ($api['data'] as $project) {
                if (empty($project['id'])) {
                    continue;
                }

                $label = $project['name'] ?? $project['id'];
                if (! empty($project['url'])) {
                    $label .= ' ('.$project['url'].')';
                }

                $projects[$project['id']] = $label;
            }
        }

        return [
            'projects' => $projects,
            'loaded' => true,
        ];
    }
}
