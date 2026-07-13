<?php

namespace VoiceThisText\VttForWordPress\Admin;

class EditorAssets
{
    public function __construct()
    {
        add_action('enqueue_block_editor_assets', [$this, 'enqueue']);
    }

    public function enqueue(): void
    {
        $postTypes = SettingsPage::get('post_types', ['post']);
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        if ($screen && !in_array($screen->post_type, (array) $postTypes, true)) {
            return;
        }

        wp_enqueue_script(
            'vtt-editor',
            plugin_dir_url(VTTFORWORDPRESS_PLUGIN_FILE) . 'assets/js/editor.js',
            [
                'wp-blocks',
                'wp-block-editor',
                'wp-components',
                'wp-compose',
                'wp-element',
                'wp-hooks',
                'wp-i18n',
                'wp-rich-text',
            ],
            VTTFORWORDPRESS_PLUGIN_VERSION,
            true
        );

        wp_enqueue_style(
            'vtt-editor',
            plugin_dir_url(VTTFORWORDPRESS_PLUGIN_FILE) . 'assets/css/editor.css',
            [],
            VTTFORWORDPRESS_PLUGIN_VERSION
        );
    }
}
