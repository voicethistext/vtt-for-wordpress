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
        add_action('plugins_loaded', [$this, 'loadTextdomain']);

        new \VoiceThisText\VttForWordPress\Admin\SettingsPage;
        new \VoiceThisText\VttForWordPress\Admin\AjaxHandler;
        new \VoiceThisText\VttForWordPress\Admin\Metabox;
        new \VoiceThisText\VttForWordPress\Admin\PostsListIntegration;
        new \VoiceThisText\VttForWordPress\Api\WebhookController;
        new \VoiceThisText\VttForWordPress\Filters\AddPlayerToPost;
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

    public function loadTextdomain(): void
    {
        load_plugin_textdomain(
            'vtt-for-wordpress',
            false,
            dirname(plugin_basename(VTTFORWORDPRESS_PLUGIN_FILE)).'/languages/'
        );
    }
}
