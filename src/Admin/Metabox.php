<?php

namespace VoiceThisText\VttForWordPress\Admin;

use Jeffreyvr\WPMetaBox\WPMetaBox;
use VoiceThisText\VttForWordPress\View;

class Metabox
{
    public function __construct()
    {
        add_action('admin_init', [$this, 'register']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
    }

    public function enqueue($hook)
    {
        // Only load on post edit screens
        if (!in_array($hook, ['post.php', 'post-new.php'])) {
            return;
        }

        wp_enqueue_script('alpinejs', plugin_dir_url(VTTFORWORDPRESS_PLUGIN_FILE) . '/assets/js/alpinejs.min.js', [], '3.14.8', ['strategy' => 'defer']);
    }

    public function register()
    {
        if (! Settings::get('api.api_key')) {
            return;
        }

        $meta_box = WPMetaBox::post('VoiceThisText')
            ->set_post_type('post');

        $meta_box->add_callback(function () {
            global $post;

            $generationId = get_post_meta($post->ID, '_vtt_generation_id', true);

            return View::render('admin.meta-box', compact('generationId', 'post'));
        });

        $meta_box->make();
    }
}
