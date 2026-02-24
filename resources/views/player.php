<?php

if (!defined('ABSPATH')) {
    exit;
}
?>
<div
    data-voicethistext="<?php echo esc_attr($generationId); ?>"
    <?php if (!empty($variant)): ?>data-variant="<?php echo esc_attr($variant); ?>"<?php endif; ?>
    <?php if (!empty($theme)): ?>data-theme="<?php echo esc_attr($theme); ?>"<?php endif; ?>
    <?php if (!empty($color)): ?>data-color="<?php echo esc_attr($color); ?>"<?php endif; ?>
    <?php if (!empty($transcript)): ?>data-transcript="<?php echo esc_attr($transcript); ?>"<?php endif; ?>
    <?php if (!empty($transcriptTarget)): ?>data-transcript-target="<?php echo esc_attr($transcriptTarget); ?>"<?php endif; ?>
    <?php if (!empty($mode)): ?>data-mode="<?php echo esc_attr($mode); ?>"<?php endif; ?>
    <?php if (!empty($toggleText)): ?>data-toggle-text="<?php echo esc_attr($toggleText); ?>"<?php endif; ?>
    <?php if (!empty($toggleStopText)): ?>data-toggle-stop-text="<?php echo esc_attr($toggleStopText); ?>"<?php endif; ?>
    <?php if (!empty($toggleVariant)): ?>data-toggle-variant="<?php echo esc_attr($toggleVariant); ?>"<?php endif; ?>
    <?php if (!empty($showDownload)): ?>data-show-download="true"<?php endif; ?>
    data-show-volume="<?php echo $showVolume ? 'true' : 'false'; ?>"
    data-show-speed="<?php echo $showSpeed ? 'true' : 'false'; ?>"
></div>
