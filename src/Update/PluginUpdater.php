<?php

namespace VoiceThisText\VttForWordPress\Update;

use stdClass;
use WP_Upgrader;

class PluginUpdater
{
    private const PLUGIN_SLUG = 'vtt-for-wordpress';
    private const PLUGIN_FILE = 'vtt-for-wordpress/vtt-for-wordpress.php';

    private string $updateUrl;
    private string $cacheKey = 'vtt_for_wordpress_updater';

    public function __construct()
    {
        $this->updateUrl = defined('VTT_UPDATE_URL')
            ? esc_url_raw(VTT_UPDATE_URL)
            : $this->defaultUpdateUrl();

        add_filter('plugins_api', [$this, 'pluginInfo'], 20, 3);
        add_filter('site_transient_update_plugins', [$this, 'checkUpdate']);
        add_action('upgrader_process_complete', [$this, 'purgeCache'], 10, 2);
    }

    private function defaultUpdateUrl(): string
    {
        $env = wp_get_environment_type();
        $base = ($env === 'development' || $env === 'local')
            ? 'https://voicethistext.test'
            : 'https://voicethistext.com';

        return $base . '/api/wordpress/update-check';
    }

    private function fetchUpdateData(): object|false
    {
        $cached = get_transient($this->cacheKey);

        if ($cached === 'error') {
            return false;
        }

        if ($cached !== false) {
            $decoded = json_decode($cached);

            return ($decoded instanceof stdClass) ? $decoded : false;
        }

        $response = wp_remote_get($this->updateUrl, [
            'timeout' => 10,
            'sslverify' => defined('VTT_SSL_VERIFY') ? VTT_SSL_VERIFY : true,
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            set_transient($this->cacheKey, 'error', 10 * MINUTE_IN_SECONDS);

            return false;
        }

        $body = wp_remote_retrieve_body($response);

        if (empty($body)) {
            set_transient($this->cacheKey, 'error', 10 * MINUTE_IN_SECONDS);

            return false;
        }

        set_transient($this->cacheKey, $body, DAY_IN_SECONDS);

        $decoded = json_decode($body);

        return ($decoded instanceof stdClass) ? $decoded : false;
    }

    public function pluginInfo(object|array|bool $result, string $action, object $args): object|array|bool
    {
        if ($action !== 'plugin_information' || ($args->slug ?? '') !== self::PLUGIN_SLUG) {
            return $result;
        }

        $remote = $this->fetchUpdateData();

        if (! $remote || empty($remote->version)) {
            return $result;
        }

        $pluginData = get_plugin_data(VTTFORWORDPRESS_PLUGIN_FILE);

        $info = clone $remote;
        $info->name = $pluginData['Name'];
        $info->slug = self::PLUGIN_SLUG;
        $info->sections = (array) ($info->sections ?? []);

        return $info;
    }

    public function checkUpdate(object|bool $transient): object|bool
    {
        if (empty($transient->checked)) {
            return $transient;
        }

        $res = (object) [
            'id' => self::PLUGIN_FILE,
            'slug' => self::PLUGIN_SLUG,
            'plugin' => self::PLUGIN_FILE,
            'new_version' => VTTFORWORDPRESS_PLUGIN_VERSION,
            'url' => '',
            'package' => '',
            'icons' => [],
            'banners' => [],
            'banners_rtl' => [],
            'tested' => '',
            'requires_php' => '',
            'compatibility' => new stdClass(),
        ];

        $remote = $this->fetchUpdateData();

        if ($remote && ! empty($remote->version)
            && version_compare(VTTFORWORDPRESS_PLUGIN_VERSION, $remote->version, '<')
        ) {
            $res->new_version = $remote->version;
            $res->package = $remote->download_url ?? '';
            $res->tested = $remote->tested ?? '';
            $res->requires_php = $remote->requires_php ?? '';

            $transient->response[self::PLUGIN_FILE] = $res;
        } else {
            $transient->no_update[self::PLUGIN_FILE] = $res;
        }

        return $transient;
    }

    public function purgeCache(WP_Upgrader $upgrader, array $options): void
    {
        if ($options['action'] !== 'update' || $options['type'] !== 'plugin') {
            return;
        }

        foreach ($options['plugins'] ?? [] as $plugin) {
            if ($plugin === self::PLUGIN_FILE) {
                delete_transient($this->cacheKey);

                return;
            }
        }
    }
}
