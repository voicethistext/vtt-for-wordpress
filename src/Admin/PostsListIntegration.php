<?php

namespace VoiceThisText\VttForWordPress\Admin;

use VoiceThisText\VttForWordPress\Helpers\ContentHasher;
use VoiceThisText\VttForWordPress\Jobs\GenerateAudioGenerationJob;
use VoiceThisText\VttForWordPress\Jobs\RegenerateAudioGenerationJob;

class PostsListIntegration
{
    public function __construct()
    {
        $postTypes = SettingsPage::get('post_types', ['post']);

        foreach ((array) $postTypes as $postType) {
            add_filter("manage_{$postType}_posts_columns", [$this, 'addColumn']);
            add_action("manage_{$postType}_posts_custom_column", [$this, 'renderColumn'], 10, 2);
            add_filter("bulk_actions-edit-{$postType}", [$this, 'addBulkActions']);
            add_filter("handle_bulk_actions-edit-{$postType}", [$this, 'handleBulkAction'], 10, 3);
        }

        add_action('admin_notices', [$this, 'showBulkActionNotice']);
    }

    /**
     * Add the Audio column to the posts list.
     */
    public function addColumn(array $columns): array
    {
        $newColumns = [];

        foreach ($columns as $key => $value) {
            $newColumns[$key] = $value;

            // Insert after title column
            if ($key === 'title') {
                $newColumns['vtt_audio'] = __('Audio', 'vttforwordpress');
            }
        }

        return $newColumns;
    }

    /**
     * Render the Audio column content.
     */
    public function renderColumn(string $column, int $postId): void
    {
        if ($column !== 'vtt_audio') {
            return;
        }

        $generationId = get_post_meta($postId, '_vtt_generation_id', true);
        $status = get_post_meta($postId, '_vtt_generation_status', true);

        if (empty($generationId)) {
            echo '<span class="dashicons dashicons-minus" style="color: #a7aaad;" title="' . esc_attr__('No audio', 'vttforwordpress') . '"></span>';
            return;
        }

        if (in_array($status, ['pending', 'processing'])) {
            echo '<span class="dashicons dashicons-update" style="color: #2271b1;" title="' . esc_attr__('Processing', 'vttforwordpress') . '"></span>';
            return;
        }

        if ($status === 'failed') {
            echo '<span class="dashicons dashicons-warning" style="color: #d63638;" title="' . esc_attr__('Failed', 'vttforwordpress') . '"></span>';
            return;
        }

        if ($status === 'completed') {
            if (ContentHasher::hasChanged($postId)) {
                echo '<span class="dashicons dashicons-yes-alt" style="color: #dba617;" title="' . esc_attr__('Audio ready - content changed', 'vttforwordpress') . '"></span>';
            } else {
                echo '<span class="dashicons dashicons-yes-alt" style="color: #00a32a;" title="' . esc_attr__('Audio ready', 'vttforwordpress') . '"></span>';
            }
            return;
        }

        // Unknown status
        echo '<span class="dashicons dashicons-minus" style="color: #a7aaad;"></span>';
    }

    /**
     * Add bulk actions to the dropdown.
     */
    public function addBulkActions(array $actions): array
    {
        $actions['vtt_generate_audio'] = __('Generate Audio', 'vttforwordpress');
        $actions['vtt_regenerate_audio'] = __('Regenerate Audio', 'vttforwordpress');

        return $actions;
    }

    /**
     * Handle bulk action execution.
     */
    public function handleBulkAction(string $redirectTo, string $action, array $postIds): string
    {
        if (!in_array($action, ['vtt_generate_audio', 'vtt_regenerate_audio'])) {
            return $redirectTo;
        }

        $queued = 0;
        $skipped = 0;
        $delay = 0;

        foreach ($postIds as $postId) {
            $postId = absint($postId);

            if (!current_user_can('edit_post', $postId)) {
                $skipped++;
                continue;
            }

            $generationId = get_post_meta($postId, '_vtt_generation_id', true);
            $status = get_post_meta($postId, '_vtt_generation_status', true);

            // Skip posts that are currently processing
            if (in_array($status, ['pending', 'processing'])) {
                $skipped++;
                continue;
            }

            if ($action === 'vtt_generate_audio') {
                // Generate: only for posts without audio
                if (!empty($generationId)) {
                    $skipped++;
                    continue;
                }

                update_post_meta($postId, '_vtt_generation_status', 'pending');
                update_post_meta($postId, '_vtt_generation_started_at', time());
                GenerateAudioGenerationJob::dispatch(function($job) use ($delay) {
                    $job->withDelay($delay);
                }, ['postId' => $postId]);
                $queued++;
                $delay += 2; // 2 second delay between jobs
            } else {
                // Regenerate: only for posts with existing audio
                if (empty($generationId)) {
                    $skipped++;
                    continue;
                }

                update_post_meta($postId, '_vtt_generation_status', 'pending');
                update_post_meta($postId, '_vtt_generation_started_at', time());
                RegenerateAudioGenerationJob::dispatch(function($job) use ($delay) {
                    $job->withDelay($delay);
                }, ['postId' => $postId]);
                $queued++;
                $delay += 2; // 2 second delay between jobs
            }
        }

        // Add query args for admin notice
        $redirectTo = add_query_arg([
            'vtt_bulk_action' => $action,
            'vtt_queued' => $queued,
            'vtt_skipped' => $skipped,
        ], $redirectTo);

        return $redirectTo;
    }

    /**
     * Show admin notice after bulk action.
     */
    public function showBulkActionNotice(): void
    {
        if (empty($_GET['vtt_bulk_action'])) {
            return;
        }

        $action = sanitize_text_field($_GET['vtt_bulk_action']);
        $queued = isset($_GET['vtt_queued']) ? absint($_GET['vtt_queued']) : 0;
        $skipped = isset($_GET['vtt_skipped']) ? absint($_GET['vtt_skipped']) : 0;

        if ($queued === 0 && $skipped === 0) {
            return;
        }

        $actionLabel = $action === 'vtt_generate_audio'
            ? __('generation', 'vttforwordpress')
            : __('regeneration', 'vttforwordpress');

        $messages = [];

        if ($queued > 0) {
            $messages[] = sprintf(
                /* translators: 1: number of posts, 2: action type (generation/regeneration) */
                _n(
                    'Queued %1$d post for audio %2$s.',
                    'Queued %1$d posts for audio %2$s.',
                    $queued,
                    'vttforwordpress'
                ),
                $queued,
                $actionLabel
            );
        }

        if ($skipped > 0) {
            $messages[] = sprintf(
                /* translators: %d: number of posts skipped */
                _n(
                    '%d post was skipped.',
                    '%d posts were skipped.',
                    $skipped,
                    'vttforwordpress'
                ),
                $skipped
            );
        }

        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(implode(' ', $messages)) . '</p></div>';
    }
}
