<?php

namespace VoiceThisText\VttForWordPress;

class VTTForWordpress
{
    /**
     * @var VTTForWordpress
     */
    private static $instance;

    public static function instance(): self
    {
        if (! isset(self::$instance) && ! (self::$instance instanceof VTTForWordpress)) {
            self::$instance = new VTTForWordpress();
        }

        return self::$instance;
    }

    public function __construct()
    {
        new \VoiceThisText\VttForWordPress\Admin\SettingsPage;
        new \VoiceThisText\VttForWordPress\Admin\AjaxHandler;
        new \VoiceThisText\VttForWordPress\Admin\AdminNotices;
        new \VoiceThisText\VttForWordPress\Admin\Metabox;
        new \VoiceThisText\VttForWordPress\Admin\EditorAssets;
        new \VoiceThisText\VttForWordPress\Admin\PostsListIntegration;
        new \VoiceThisText\VttForWordPress\Api\WebhookController;
        new \VoiceThisText\VttForWordPress\Filters\AddPlayerToPost;
        new \VoiceThisText\VttForWordPress\Update\PluginUpdater;
        \VoiceThisText\VttForWordPress\Actions\GenerateAudioGeneration::init();
        \VoiceThisText\VttForWordPress\Actions\RegenerateAudioGeneration::init();

        add_action('init', [$this, 'bootJobScheduler']);

    }

    public function bootJobScheduler(): void
    {
        \Jeffreyvr\WPJobScheduler\WPJobScheduler::instance()
            ->projectRootPath(VTTFORWORDPRESS_PLUGIN_DIR)
            ->scheduler(function () {
                // Jobs are dispatched on-demand, no scheduled jobs needed
            })
            ->boot();
    }
}
