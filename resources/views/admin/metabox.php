<?php

if (!defined('ABSPATH')) {
    exit;
}
/**
 * VoiceThisText Metabox View
 *
 * @var WP_Post $post
 * @var string $generationId
 * @var string $status
 * @var string $generatedAt
 * @var string $error
 * @var string $baseUrl
 * @var bool $contentChanged
 */

$hasAudio = !empty($generationId) && $status === 'completed';
$isProcessing = !empty($generationId) && in_array($status, ['pending', 'processing']);
$hasFailed = $status === 'failed';
?>

<div id="vtt-metabox" class="vtt-metabox" data-post-id="<?php echo esc_attr($post->ID); ?>">
    <?php if ($hasAudio): ?>
        <!-- Completed State -->
        <div class="vtt-status vtt-status--completed">
            <span class="dashicons dashicons-yes-alt"></span>
            <?php esc_html_e('Audio ready', 'vtt-for-wordpress'); ?>
        </div>

        <?php if ($contentChanged): ?>
            <div class="vtt-notice vtt-notice--warning">
                <span class="dashicons dashicons-info"></span>
                <?php esc_html_e('Content has changed since audio was generated.', 'vtt-for-wordpress'); ?>
            </div>
        <?php endif; ?>

        <div class="vtt-player">
            <div data-variant="compact" data-show-download="true" data-show-speed="true" data-voicethistext="<?php echo esc_attr($generationId); ?>"></div>
            <script src="<?php echo esc_url($baseUrl . '/js/embed.min.js'); ?>" defer></script>
        </div>

        <?php if ($generatedAt): ?>
            <p class="vtt-meta">
                <?php
                printf(
                    /* translators: %s: formatted date */
                    esc_html__('Generated %s', 'vtt-for-wordpress'),
                    esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($generatedAt)))
                );
                ?>
            </p>
        <?php endif; ?>

        <div class="vtt-actions">
            <a href="<?php echo esc_url($baseUrl . '/g/' . $generationId); ?>" target="_blank" class="button">
                <?php esc_html_e('View in VoiceThisText', 'vtt-for-wordpress'); ?>
                <span class="dashicons dashicons-external"></span>
            </a>
            <button type="button" class="button vtt-btn-regenerate">
                <?php esc_html_e('Regenerate', 'vtt-for-wordpress'); ?>
            </button>
            <button type="button" class="button vtt-btn-delete">
                <span class="dashicons dashicons-trash"></span>
            </button>
        </div>

    <?php elseif ($isProcessing): ?>
        <!-- Processing State -->
        <div class="vtt-status vtt-status--processing">
            <span class="spinner is-active"></span>
            <?php esc_html_e('Generating audio...', 'vtt-for-wordpress'); ?>
        </div>

        <div class="vtt-progress">
            <div class="vtt-progress-bar">
                <div class="vtt-progress-bar-inner"></div>
            </div>
            <p class="description">
                <?php esc_html_e('This may take a minute. You can continue editing.', 'vtt-for-wordpress'); ?>
            </p>
        </div>

    <?php elseif ($hasFailed): ?>
        <!-- Failed State -->
        <div class="vtt-status vtt-status--failed">
            <span class="dashicons dashicons-warning"></span>
            <?php esc_html_e('Generation failed', 'vtt-for-wordpress'); ?>
        </div>

        <?php if ($error): ?>
            <div class="notice notice-error inline">
                <p><?php echo esc_html($error); ?></p>
            </div>
        <?php endif; ?>

        <div class="vtt-actions">
            <button type="button" class="button button-primary <?php echo !empty($generationId) ? 'vtt-btn-regenerate' : 'vtt-btn-generate'; ?>">
                <?php esc_html_e('Try Again', 'vtt-for-wordpress'); ?>
            </button>
            <button type="button" class="button vtt-btn-delete">
                <?php esc_html_e('Dismiss', 'vtt-for-wordpress'); ?>
            </button>
        </div>

    <?php else: ?>
        <!-- Initial State -->
        <div class="vtt-initial">
            <p class="description">
                <?php esc_html_e('Generate audio from this post\'s content using VoiceThisText.', 'vtt-for-wordpress'); ?>
            </p>

            <div class="vtt-unsaved-notice" style="display: none;">
                <div class="notice notice-warning inline">
                    <p><?php esc_html_e('Please save the post before generating audio.', 'vtt-for-wordpress'); ?></p>
                </div>
            </div>

            <button type="button" style="display: flex; align-items: center; gap: 4px;" class="button button-primary vtt-btn-generate">
                <span class="dashicons dashicons-controls-volumeon"></span>
                <?php esc_html_e('Generate Audio', 'vtt-for-wordpress'); ?>
            </button>
        </div>
    <?php endif; ?>
</div>
