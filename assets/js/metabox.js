/**
 * VoiceThisText Metabox JavaScript
 */
(function() {
    'use strict';

    const metabox = document.getElementById('vtt-metabox');
    if (!metabox) return;

    const postId = metabox.dataset.postId;
    const { ajaxUrl, nonce, i18n } = window.vttMetabox || {};

    let pollInterval = null;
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
                <p class="description">${wp.i18n?.__('This may take a minute. You can continue editing.', 'vtt-for-wordpress') || 'This may take a minute. You can continue editing.'}</p>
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

        pollInterval = setInterval(() => {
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
                        // Reload to get fresh state
                        location.reload();
                    }
                } else {
                    stopPolling();
                    showError(data.data?.message || i18n.error);
                }
            })
            .catch(() => {
                stopPolling();
                showError(i18n.error);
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

    function showError(message) {
        metabox.innerHTML = `
            <div class="vtt-status vtt-status--failed">
                <span class="dashicons dashicons-warning"></span>
                ${wp.i18n?.__('Error', 'vtt-for-wordpress') || 'Error'}
            </div>
            <div class="notice notice-error inline">
                <p>${escapeHtml(message)}</p>
            </div>
            <div class="vtt-actions">
                <button type="button" class="button button-primary vtt-btn-generate">
                    ${wp.i18n?.__('Try Again', 'vtt-for-wordpress') || 'Try Again'}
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
