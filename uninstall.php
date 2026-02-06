<?php
/**
 * VoiceThisText Uninstall
 *
 * Fired when the plugin is uninstalled.
 *
 * @package VoiceThisText
 */

// If uninstall not called from WordPress, exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('vtt_for_wordpress');

// Optionally clean up post meta (uncomment if you want to remove all audio data on uninstall)
// global $wpdb;
// $wpdb->delete($wpdb->postmeta, ['meta_key' => '_vtt_generation_id']);
// $wpdb->delete($wpdb->postmeta, ['meta_key' => '_vtt_generation_status']);
// $wpdb->delete($wpdb->postmeta, ['meta_key' => '_vtt_audio_generated_at']);
// $wpdb->delete($wpdb->postmeta, ['meta_key' => '_vtt_error']);
