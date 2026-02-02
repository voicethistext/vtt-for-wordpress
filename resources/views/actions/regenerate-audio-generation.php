<?php
use VoiceThisText\VttForWordPress\Client\Api;
$baseUrl = Api::getBaseUrl();
$nonce = wp_create_nonce('vtt_generate_audio');
?>
<div x-data="{
    hasPollMethod: <?php echo method_exists($class, 'poll') ? 'true' : 'false' ?>,
    mayPoll: false,
    pollInterval: null,
    isEditedPostNew: false,
    hasChangedContent: false,
    disableButton: false,
    nonce: '<?php echo esc_js($nonce); ?>',

    init() {
        this.$watch('mayPoll', (newValue) => {
            if (newValue && this.hasPollMethod) {
                this.startPolling();
            } else {
                this.stopPolling();
            }
        });

        wp.data.subscribe(() => {
            this.isEditedPostNew = wp.data.select('core/editor').isEditedPostNew();
            this.hasChangedContent = wp.data.select('core/editor').hasChangedContent();
        })
    },

    startPolling() {
        if (!this.pollInterval) {
            this.pollInterval = setInterval(() => {
                this.poll();
            }, 5000);
        }
    },

    stopPolling() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        }
    },

    poll() {
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: '<?php echo sanitize_key(get_class($class)); ?>_poll',
                postId: <?php echo get_the_ID(); ?>,
                nonce: this.nonce
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.$refs.output.innerHTML = data.data?.html;
                this.displayButton = data.data?.displayButton;
                this.mayPoll = data.data?.mayPoll;
                this.disableButton = false
            } else {
                this.$refs.output.innerHTML = 'Error: ' + (data.data?.message || 'Unknown error');
                this.stopPolling();
            }
        })
        .catch(error => {
            this.$refs.output.innerHTML = 'AJAX request failed';
            this.stopPolling();
        });
    },

    handle() {
        this.disableButton = true

        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: '<?php echo sanitize_key(get_class($class)); ?>_handle',
                postId: <?php echo get_the_ID(); ?>,
                nonce: this.nonce
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.$refs.output.innerHTML = data.data?.html ?? '';
                this.displayButton = false;
                this.mayPoll = data.data?.mayPoll;
            } else {
                this.$refs.output.innerHTML = 'Error: ' + (data.data?.message || 'Unknown error');
            }
        })
        .catch(error => {
            this.$refs.output.innerHTML = 'AJAX request failed';
        });
    }
}">
    <div x-show="hasChangedContent">
        <p>Your posts currently has unsaved changes. Please save before you generate.</p>
    </div>

    <button :disabled="hasChangedContent || disableButton" x-on:click="handle" class="button-primary">Regenerate</button>

    <a href="<?php echo esc_url($baseUrl); ?>/g/<?php echo esc_attr($generationId); ?>" target="_blank" class="button" style="display: inline-flex; gap: 4px; align-items: center;">
        View in VoiceThisText
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 14px;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
        </svg>
    </a>

    <div x-ref="output"></div>
</div>
