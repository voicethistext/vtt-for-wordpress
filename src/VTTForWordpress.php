<?php

namespace Jeffreyvr\VTTForWordPress;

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

        new \Jeffreyvr\VTTForWordpress\Admin\Settings;
        new \Jeffreyvr\VTTForWordpress\Admin\Metabox;
        new \Jeffreyvr\VTTForWordpress\Filters\AddPlayerToPost;
        \Jeffreyvr\VTTForWordpress\Actions\GenerateAudioGeneration::init();
        \Jeffreyvr\VTTForWordpress\Actions\RegenerateAudioGeneration::init();

        \Jeffreyvr\WPJobScheduler\WPJobScheduler::instance()
            ->projectRootPath(VTTFORWORDPRESS_PLUGIN_DIR)
            ->scheduler(function () {
                // here we will put the scheduled jobs
            })
            ->boot();
    }

    public function loadTextdomain(): void
    {
        load_plugin_textdomain(
            'vttforwordpress',
            false,
            dirname(plugin_basename(VTTFORWORDPRESS_PLUGIN_FILE)).'/languages/'
        );
    }
}
