<script src="<?php echo esc_url($baseUrl); ?>/js/transcript-sync.js?1"></script>
<script defer>
VoiceThisTextSync.init({
    generationId: '<?php echo esc_attr($generationId); ?>',
    targetSelector: '<?php echo esc_js($targetSelector); ?>'
});
</script>
