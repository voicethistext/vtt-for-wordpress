<?php

namespace VoiceThisText\VttForWordPress\Admin;

use VoiceThisText\VttForWordPress\Helpers\ProjectAssignment;

class AdminNotices
{
    public function __construct()
    {
        add_action('admin_notices', [$this, 'renderProjectDeletedNotice']);
        add_action('wp_ajax_vtt_dismiss_project_notice', [$this, 'dismissProjectNotice']);
    }

    public function renderProjectDeletedNotice(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        if (! ProjectAssignment::hasDeletedProjectNotice()) {
            return;
        }

        $settingsUrl = admin_url('options-general.php?page=' . SettingsPage::PAGE_SLUG);
        ?>
        <div class="notice notice-warning is-dismissible vtt-project-deleted-notice">
            <p>
                <?php
                echo wp_kses_post(
                    sprintf(
                        /* translators: %s: settings page URL */
                        __('The VoiceThisText project configured for this site is no longer available (it may have been deleted). New audio will be created without a project until you <a href="%s">select or create a project</a> in settings.', 'voicethistext'),
                        esc_url($settingsUrl)
                    )
                );
                ?>
            </p>
        </div>
        <script>
        (function () {
            var notice = document.querySelector('.vtt-project-deleted-notice');
            if (!notice) return;
            notice.addEventListener('click', function (e) {
                if (!e.target.classList.contains('notice-dismiss')) return;
                var data = new FormData();
                data.append('action', 'vtt_dismiss_project_notice');
                data.append('nonce', <?php echo wp_json_encode(wp_create_nonce('vtt_dismiss_project_notice')); ?>);
                if (typeof ajaxurl !== 'undefined') {
                    fetch(ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' });
                }
            });
        })();
        </script>
        <?php
    }

    public function dismissProjectNotice(): void
    {
        check_ajax_referer('vtt_dismiss_project_notice', 'nonce');

        if (! current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        ProjectAssignment::clearDeletedProjectNotice();
        wp_send_json_success();
    }
}
