# Changelog

All notable changes to `VoiceThisText` will be documented in this file.

## 1.1.2 - 2026-12-17

- Fixed: loading the plugin no longer cancels recurring jobs that other plugins have scheduled.
- Changed: the plugin now requires `jeffreyvanrossum/wp-job-scheduler` ^0.1.4.

## 1.1.1 - 2026-09-15

- Added: `vtt_should_show_player` filter to hide the player (and embed script) per post.

## 1.1.0 - 2026-07-13

- Added: exclude content from audio narration in the block editor (block toolbar, sidebar toggle, and inline format) via the `audio-skip` class.
- Added: global Project setting — select an existing VoiceThisText project or create one for this site so generations are attributed via `project_id`.
- Changed: plugin updates are served from GitHub releases via `yahnis-elsts/plugin-update-checker` (release zip assets including `vendor/`).
- Fixed: TTS content transform preserves `audio-skip` / `data-audio-skip` markers (including on wrappers like images/figures) so excluded regions reach VoiceThisText correctly.
- Improved: if a configured project was deleted in VoiceThisText, clear it, retry generation without a project, and show an admin notice to re-select.

## 1.0.1 - 2026-04-24

- Added: self-hosted plugin update mechanism so sites receive updates from voicethistext.com.
- Improved: metabox polling now stops after 3 minutes with a "Still working..." message instead of surfacing spurious errors when background jobs run long.
- Changed: generation completion and failure are shown inline with an explicit "Reload" button — the metabox no longer refreshes the page automatically.
- Fixed: removed a broken template reference in the generation/regeneration AJAX response.

## 1.0.0 - 2026-02-24

- Initial release
