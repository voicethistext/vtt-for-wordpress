<?php

namespace VoiceThisText\VttForWordPress\Update;

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

/**
 * Serves plugin updates from GitHub releases instead of wordpress.org.
 */
class PluginUpdater
{
    private const REPOSITORY = 'https://github.com/voicethistext/vtt-for-wordpress/';

    private const PLUGIN_SLUG = 'vtt-for-wordpress';

    /**
     * Matches the release asset from the release workflow, e.g.
     * vtt-for-wordpress_1.1.0.zip or vtt-for-wordpress_v1.1.0.zip.
     */
    private const ASSET_PATTERN = '/vtt-for-wordpress(_.*)?\.zip$/i';

    public function __construct()
    {
        $this->register();
    }

    public function register(): void
    {
        if (! class_exists(PucFactory::class)) {
            return;
        }

        $checker = PucFactory::buildUpdateChecker(
            self::REPOSITORY,
            VTTFORWORDPRESS_PLUGIN_FILE,
            self::PLUGIN_SLUG,
        );

        // Prefer the attached zip asset over GitHub's source archive so vendor/ is present.
        $api = $checker->getVcsApi();

        if (method_exists($api, 'enableReleaseAssets')) {
            $api->enableReleaseAssets(self::ASSET_PATTERN);
        }

        // Optional: define('VTT_GITHUB_TOKEN', 'ghp_...'); for higher rate limits / private repos.
        if (defined('VTT_GITHUB_TOKEN') && VTT_GITHUB_TOKEN !== '') {
            $checker->setAuthentication((string) VTT_GITHUB_TOKEN);
        }

        // PUC defaults to a 3s timeout, which often yields http_request_failed against GitHub
        // (several sequential API calls for release metadata, plugin header, readme, …).
        add_filter(
            'puc_request_info_options-'.self::PLUGIN_SLUG,
            [$this, 'filterRequestOptions']
        );
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function filterRequestOptions(array $options): array
    {
        $options['timeout'] = 15;

        if (! isset($options['headers']) || ! is_array($options['headers'])) {
            $options['headers'] = [];
        }

        // GitHub requires a User-Agent; be explicit in case another filter stripped it.
        if (empty($options['headers']['User-Agent'])) {
            $options['headers']['User-Agent'] = 'WordPress/'.get_bloginfo('version').'; VoiceThisText/'.VTTFORWORDPRESS_PLUGIN_VERSION;
        }

        return $options;
    }
}
