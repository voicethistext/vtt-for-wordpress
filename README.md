# VTT for WordPress

Integrate [VoiceThisText](https://voicethistext.com) with WordPress to automatically generate audio versions of your posts using your own TTS provider.

## Description

VTT for WordPress allows you to easily integrate [VoiceThisText](https://voicethistext.com) with your WordPress site. Automatically generate high-quality AI-powered audio versions of your blog posts, giving your readers the option to listen instead of read.

VoiceThisText connects to your own TTS provider accounts (ElevenLabs, OpenAI, etc.), so you have full control over the voices and models used.

## Features

- Generate audio versions of your posts using VoiceThisText
- Choose your own TTS provider (ElevenLabs, OpenAI, etc.)
- Select from voices available in your connected provider
- Optionally override the default model
- Automatically insert the audio player at the top or bottom of posts
- Optional synchronized transcript highlighting
- Regenerate audio when content changes

## Requirements

- A [VoiceThisText](https://voicethistext.com) account with API access
- A connected TTS provider (e.g., ElevenLabs, OpenAI)
- PHP 8.0 or higher
- WordPress 6.0 or higher

## Installation

1. Download the plugin and upload to your `/wp-content/plugins/` directory
2. Run `composer install` in the plugin directory
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Go to Settings > VoiceThisText and enter your API key
5. Select your TTS provider and configure your preferred voice and player settings

## Usage

1. Edit any post in WordPress
2. In the VoiceThisText metabox, click "Generate" to create an audio version
3. The audio player will be automatically added to your post (based on your settings)
4. Use "Regenerate" to update the audio after making changes to your content

## Frequently Asked Questions

### Where do I find my API key?

You can find your API key in your VoiceThisText account settings.

### How do I connect a TTS provider?

Log in to your VoiceThisText account and connect your TTS provider (e.g., ElevenLabs, OpenAI) in the dashboard. Once connected, you can select it in the plugin settings.

### Can I use synchronized transcripts?

Yes, you can enable transcript synchronization in the plugin settings. This will highlight your content as the audio plays.

### How do I regenerate audio after updating a post?

Simply click the "Regenerate" button in the VoiceThisText metabox when editing your post.

## Transcript Sync

The plugin supports synchronized transcript highlighting. When enabled:

1. A script is loaded from VoiceThisText
2. The transcript syncs with the specified content selector(s) (default: `.entry-content`)
3. As audio plays, corresponding text in your content is highlighted

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Credits

- [Jeffrey van Rossum](https://github.com/jeffreyvr)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
