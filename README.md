# VTT for WordPress

Integrate [VoiceThisText](https://voicethistext.com) with WordPress to automatically generate AI-powered audio versions of your posts.

## Features

- Generate audio versions of your posts using VoiceThisText
- Automatically insert the audio player at the top or bottom of posts
- Optional synchronized transcript highlighting
- Regenerate audio when content changes
- Choose from multiple AI voices

## Requirements

- A [VoiceThisText](https://voicethistext.com) account with API access
- PHP 8.0 or higher
- WordPress 6.0 or higher

## Installation

1. Download the plugin and upload to your `/wp-content/plugins/` directory
2. Run `composer install` in the plugin directory
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Go to Settings > VoiceThisText and enter your API key
5. Configure your preferred voice and player settings

## Usage

1. Edit any post in WordPress
2. In the VoiceThisText metabox, click "Generate" to create an audio version
3. The audio player will be automatically added to your post (based on your settings)
4. Use "Regenerate" to update the audio after making changes to your content

## API Endpoints

The plugin uses the following VoiceThisText API endpoints:

- `GET /api/v1/voices` - List available voices
- `GET /api/v1/audio-generations` - List audio generations
- `GET /api/v1/audio-generations/{id}` - Get specific audio generation
- `POST /api/v1/audio-generations` - Create new audio generation

### Development Mode

When WordPress is in development mode (`WP_ENVIRONMENT_TYPE=development` or `local`), the plugin uses `https://voicethistext.test` instead of `https://voicethistext.com`.

## Transcript Sync

The plugin supports synchronized transcript highlighting. When enabled:

1. A script is loaded from VoiceThisText
2. The transcript syncs with the specified content selector (default: `.entry-content`)
3. As audio plays, corresponding text in your content is highlighted

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Credits

- [Jeffrey van Rossum](https://github.com/jeffreyvr)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
