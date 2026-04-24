/**
 * VoiceThisText Metabox JavaScript
 */
(function() {
    'use strict';

    const metabox = document.getElementById('vtt-metabox');
    if (!metabox) return;

    const postId = metabox.dataset.postId;
    const { ajaxUrl, nonce, i18n } = window.vttMetabox || {};

    const POLL_MAX_MS = 3 * 60 * 1000;
    let pollInterval = null;
    let pollStartedAt = null;
    let hasUnsavedChanges = false;

    // Watch for unsaved changes in Gutenberg
    if (wp?.data?.subscribe) {
        wp.data.subscribe(() => {
            const editor = wp.data.select('core/editor');
            if (editor) {
                hasUnsavedChanges = editor.hasChangedContent() || editor.isEditedPostNew();
                updateUnsavedNotice();
            }
        });
    }

    function updateUnsavedNotice() {
        const notice = metabox.querySelector('.vtt-unsaved-notice');
        const generateBtn = metabox.querySelector('.vtt-btn-generate');

        if (notice) {
            notice.style.display = hasUnsavedChanges ? 'block' : 'none';
        }
        if (generateBtn) {
            generateBtn.disabled = hasUnsavedChanges;
        }
    }

    // Event delegation for buttons
    metabox.addEventListener('click', function(e) {
        const target = e.target.closest('button');
        if (!target) return;

        if (target.classList.contains('vtt-btn-generate')) {
            e.preventDefault();
            if (!hasUnsavedChanges) {
                generateAudio('voicethistextvttforwordpressactionsgenerateaudiogeneration_handle');
            }
        }

        if (target.classList.contains('vtt-btn-regenerate')) {
            e.preventDefault();
            generateAudio('voicethistextvttforwordpressactionsregenerateaudiogeneration_handle');
        }

        if (target.classList.contains('vtt-btn-delete')) {
            e.preventDefault();
            if (confirm(i18n.confirmDelete)) {
                deleteAudio();
            }
        }

        if (target.classList.contains('vtt-btn-refresh')) {
            e.preventDefault();
            location.reload();
        }
    });

    function generateAudio(action) {
        // Show processing state
        metabox.innerHTML = `
            <div class="vtt-status vtt-status--processing">
                <span class="spinner is-active"></span>
                ${i18n.generating}
            </div>
            <div class="vtt-progress">
                <div class="vtt-progress-bar">
                    <div class="vtt-progress-bar-inner"></div>
                </div>
                <p class="description">${wp.i18n?.__('This may take a minute. You can continue editing.', 'voicethistext') || 'This may take a minute. You can continue editing.'}</p>
            </div>
        `;

        fetch(ajaxUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: action,
                postId: postId,
                nonce: nonce
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data?.mayPoll) {
                startPolling(action.replace('_handle', '_poll'));
            } else if (!data.success) {
                showError(data.data?.message || i18n.error);
            }
        })
        .catch(() => {
            showError(i18n.error);
        });
    }

    function startPolling(pollAction) {
        if (pollInterval) return;
        pollStartedAt = Date.now();

        pollInterval = setInterval(() => {
            if (Date.now() - pollStartedAt > POLL_MAX_MS) {
                stopPolling();
                showStillWorking();
                return;
            }

            fetch(ajaxUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: pollAction,
                    postId: postId,
                    nonce: nonce
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (!data.data?.mayPoll) {
                        stopPolling();
                        if (data.data?.status === 'completed') {
                            showCompleted();
                        } else {
                            showFailed(data.data?.error || i18n.error);
                        }
                    }
                } else {
                    // The background job is decoupled from this polling loop,
                    // so transient auth/nonce hiccups here don't mean the
                    // generation failed. Fall back to the "still working"
                    // state and let the user refresh to see the final result.
                    stopPolling();
                    showStillWorking();
                }
            })
            .catch(() => {
                stopPolling();
                showStillWorking();
            });
        }, 3000);
    }

    function stopPolling() {
        if (pollInterval) {
            clearInterval(pollInterval);
            pollInterval = null;
        }
    }

    function deleteAudio() {
        fetch(ajaxUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'vtt_delete_audio',
                postId: postId,
                nonce: nonce
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                showError(data.data?.message || i18n.error);
            }
        })
        .catch(() => {
            showError(i18n.error);
        });
    }

    function showCompleted() {
        metabox.innerHTML = `
            <div class="vtt-status vtt-status--completed">
                <span class="dashicons dashicons-yes-alt" style="color: #00a32a;"></span>
                ${wp.i18n?.__('Audio generated', 'voicethistext') || 'Audio generated'}
            </div>
            <div class="notice notice-success inline">
                <p>${wp.i18n?.__('Reload the page to see the player.', 'voicethistext') || 'Reload the page to see the player.'}</p>
            </div>
            <div class="vtt-actions">
                <button type="button" class="button button-primary vtt-btn-refresh">
                    ${wp.i18n?.__('Reload', 'voicethistext') || 'Reload'}
                </button>
            </div>
        `;
    }

    function showFailed(message) {
        metabox.innerHTML = `
            <div class="vtt-status vtt-status--failed">
                <span class="dashicons dashicons-warning"></span>
                ${wp.i18n?.__('Generation failed', 'voicethistext') || 'Generation failed'}
            </div>
            <div class="notice notice-error inline">
                <p>${escapeHtml(message)}</p>
            </div>
            <div class="vtt-actions">
                <button type="button" class="button button-primary vtt-btn-refresh">
                    ${wp.i18n?.__('Reload', 'voicethistext') || 'Reload'}
                </button>
            </div>
        `;
    }

    function showStillWorking() {
        metabox.innerHTML = `
            <div class="vtt-status vtt-status--processing">
                <span class="spinner is-active"></span>
                ${wp.i18n?.__('Still working…', 'voicethistext') || 'Still working…'}
            </div>
            <div class="notice notice-info inline">
                <p>${wp.i18n?.__('This is taking a little longer than usual. Please refresh the page in a minute to check the status.', 'voicethistext') || 'This is taking a little longer than usual. Please refresh the page in a minute to check the status.'}</p>
            </div>
            <div class="vtt-actions">
                <button type="button" class="button button-primary vtt-btn-refresh">
                    ${wp.i18n?.__('Refresh', 'voicethistext') || 'Refresh'}
                </button>
            </div>
        `;
    }

    function showError(message) {
        metabox.innerHTML = `
            <div class="vtt-status vtt-status--failed">
                <span class="dashicons dashicons-warning"></span>
                ${wp.i18n?.__('Error', 'voicethistext') || 'Error'}
            </div>
            <div class="notice notice-error inline">
                <p>${escapeHtml(message)}</p>
            </div>
            <div class="vtt-actions">
                <button type="button" class="button button-primary vtt-btn-generate">
                    ${wp.i18n?.__('Try Again', 'voicethistext') || 'Try Again'}
                </button>
            </div>
        `;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Check if we need to start polling on page load (for pending/processing state)
    const processingStatus = metabox.querySelector('.vtt-status--processing');
    if (processingStatus) {
        startPolling('voicethistextvttforwordpressactionsgenerateaudiogeneration_poll');
    }

    // Initial check for unsaved state
    updateUnsavedNotice();
})();
