<?php
/**
 * VoiceThisText
 *
 * @wordpress-plugin
 * Plugin name:         VTT For Wordpress
 * Description:         Plugin to integrate VoiceThisText.com with WordPress
 * Version:             0.2.1
 * Requires at least:   6.0
 * Requires PHP:        8.0
 * Author:              Jeffrey van Rossum
 * Author URI:          https://vanrossum.dev
 * Text Domain:         vttforwordpress
 * Domain Path:         /languages
 * License:             GPLv2 or later
 * License URI:         https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

use VoiceThisText\VttForWordPress\VTTForWordpress;

define('VTTFORWORDPRESS_PLUGIN_VERSION', '0.2.1');
define('VTTFORWORDPRESS_PLUGIN_FILE', __FILE__);
define('VTTFORWORDPRESS_PLUGIN_DIR', __DIR__);

if (! class_exists(VTTForWordpress::class)) {
    if (is_file(__DIR__.'/vendor/autoload_packages.php')) {
        require_once __DIR__.'/vendor/autoload_packages.php';
    }
}

function vttForWordpress()
{
    return VTTForWordpress::instance();
}

// Deactivation hook - unregister webhook
register_deactivation_hook(__FILE__, function () {
    \VoiceThisText\VttForWordPress\Api\WebhookController::unregister();
});

vttForWordpress();
