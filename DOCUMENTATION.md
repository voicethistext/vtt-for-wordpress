# VoiceThisText for WordPress

Documentation for the VoiceThisText plugin that turns your WordPress posts into listenable audio using your own TTS providers.

## Requirements
- VoiceThisText account with API access
- Connected TTS provider in VoiceThisText (e.g., ElevenLabs, OpenAI)
- WordPress 6.0 or higher
- PHP 8.0 or higher

## Installation
1. Download the plugin (zip or clone) into `wp-content/plugins/vtt-for-wordpress`.
2. If you installed from source, run `composer install` inside the plugin directory to install PHP dependencies.
3. In WordPress Admin, go to **Plugins → Installed Plugins** and activate **VoiceThisText**.
4. Open **Settings → VoiceThisText**, enter your API key, and save.

## Configuration
1. **TTS provider**: select the provider you have connected in your VoiceThisText account.
2. **Voice & model**: choose your preferred voice and, if needed, override the model.
3. **Player placement**: choose to auto-insert at the top or bottom of posts, or toggle the “Listen to article” button.
4. **Player appearance**: pick variant (default or compact), theme, and accent color.
5. **Controls**: show or hide volume, speed, and download controls.
6. **Transcript options**: enable the built-in transcript display and/or synchronized transcript highlighting on your post content.
7. Save your changes.

## Usage
1. Edit a post in WordPress.
2. In the **VoiceThisText** metabox, click **Generate** to create audio for the current content.
3. The player is inserted automatically based on your placement settings. If transcript sync is enabled, text highlights as audio plays.
4. After editing content, click **Regenerate** in the metabox to update the audio.

## Frequently Asked Questions
- **Where do I find my API key?** In your VoiceThisText account settings.
- **How do I connect a TTS provider?** Connect the provider (e.g., ElevenLabs, OpenAI) in your VoiceThisText dashboard, then select it in the plugin settings.
- **Can I use synchronized transcripts?** Yes. Enable transcript sync in settings to highlight post content as audio plays.
- **How do I regenerate audio after edits?** Click **Regenerate** in the VoiceThisText metabox when editing the post.
- **Why isn’t the player showing on my post?** Confirm the post has a generated audio file, auto-insert is enabled (or the toggle button is visible), and your theme outputs the main content area normally.

## Troubleshooting
- **Generation stuck or failed:** Ensure your API key is valid and the connected TTS provider has quota. Try regenerating from the metabox.
- **Transcript not highlighting:** Verify transcript sync is enabled and that your content area uses the default selector (or adjust the selector in settings, if available).

## Support
For account, billing, or provider issues, use your VoiceThisText account support channels. For plugin-specific bugs, open an issue in the repository or contact the maintainer.
