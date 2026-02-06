=== VoiceThisText ===
Author URI: https://vanrossum.dev
Plugin URI: https://vanrossum.dev
Contributors: jeffreyvr
Requires at least: 6.0
Tested up to: 6.7
Stable Tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Integrate VoiceThisText with WordPress to automatically generate audio versions of your posts.

== Description ==

VTT for WordPress allows you to easily integrate [VoiceThisText](https://voicethistext.com) with your WordPress site. Automatically generate high-quality AI-powered audio versions of your blog posts, giving your readers the option to listen instead of read.

= Features =

* Generate audio versions of your posts using VoiceThisText
* Choose your own TTS Provider
* Automatically insert the audio player at the top or bottom of posts
* Optional synchronized transcript highlighting
* Regenerate audio when content changes

= Requirements =

* A [VoiceThisText](https://voicethistext.com) account with API access
* PHP 8.0 or higher
* WordPress 6.0 or higher

== Installation ==

1. Install the plugin from your WordPress admin, or upload and install the plugin folder to your plugins directory (e.g. /wp-content/plugins/)
2. Activate the plugin
3. Go to Settings > VoiceThisText and enter your API key
4. Configure your preferred voice and player settings
5. Edit a post and use the VoiceThisText metabox to generate audio

== Frequently Asked Questions ==

= Where do I find my API key? =

You can find your API key in your VoiceThisText account settings.

= Can I use synchronized transcripts? =

Yes, you can enable transcript synchronization in the plugin settings. This will highlight your content as the audio plays.

= How do I regenerate audio after updating a post? =

Simply click the "Regenerate" button in the VoiceThisText metabox when editing your post.

== Changelog ==

= 0.1.1 =
* Changes to use custom TTS providers

= 0.1.0 =
* Initial release
