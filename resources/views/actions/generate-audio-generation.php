<?php $nonce = wp_create_nonce('vtt_generate_audio'); ?>
<div x-data="{
    displayButton: true,
    hasPollMethod: <?php echo method_exists($class, 'poll') ? 'true' : 'false' ?>,
    mayPoll: false,
    isEditedPostNew: false,
    hasChangedContent: false,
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
                if(data.data?.html) {
                    this.$refs.output.innerHTML = data.data?.html;
                }
                this.displayButton = data.data?.displayButton;
                this.mayPoll = data.data?.mayPoll;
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
                this.$refs.output.innerHTML = data.data?.html;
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

    <template x-if="displayButton">
        <button x-on:click="handle" :disabled="hasChangedContent" class="button-primary">Generate</button>
    </template>

    <div x-ref="output"></div>
</div>
