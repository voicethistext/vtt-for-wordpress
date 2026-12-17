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
        $scheduler = \Jeffreyvr\WPJobScheduler\WPJobScheduler::instance();

        if (! function_exists('as_schedule_single_action')) {
            if ($scheduler->projectRootPath === null) {
                $scheduler->projectRootPath(VTTFORWORDPRESS_PLUGIN_DIR);
            }

            $scheduler->loadActionScheduler();
        }

        // This plugin only dispatches jobs. On wp-job-scheduler 0.1.3, boot()
        // unschedules recurring jobs missing from this callback, and every plugin
        // shares one schedule option, so an empty scheduler() cancels other
        // plugins' jobs. Skip that reconciliation, and leave the shared group
        // and schedule object alone.
        $previousSchedule = $scheduler->schedule;

        $scheduler->schedule = $passiveSchedule = new class extends \Jeffreyvr\WPJobScheduler\Schedule
        {
            public function finish()
            {
                return $this;
            }
        };

        try {
            $scheduler->boot();
        } finally {
            if ($scheduler->schedule === $passiveSchedule) {
                $scheduler->schedule = $previousSchedule;
            }
        }
    }
}
