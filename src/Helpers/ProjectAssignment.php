<?php

namespace VoiceThisText\VttForWordPress\Helpers;

use VoiceThisText\VttForWordPress\Admin\SettingsPage;
use VoiceThisText\VttForWordPress\Client\Response;

class ProjectAssignment
{
    public const NOTICE_OPTION = 'vtt_project_deleted_notice';

    /**
     * Add the configured global project_id to a request payload when set.
     */
    public static function applyToPayload(array $payload): array
    {
        $projectId = SettingsPage::get('project_id', '');

        if (! empty($projectId)) {
            $payload['project_id'] = $projectId;
        }

        return $payload;
    }

    /**
     * Whether the API rejected the request because project_id is invalid/deleted.
     */
    public static function responseHasInvalidProject(Response $response): bool
    {
        if ($response->status() !== 422) {
            return false;
        }

        $data = $response->json();
        $errors = $data['errors'] ?? null;

        if (! is_array($errors)) {
            return false;
        }

        return array_key_exists('project_id', $errors);
    }

    /**
     * Clear the stored project and flag an admin notice to re-select one.
     */
    public static function clearAndFlagNotice(): void
    {
        $options = get_option(SettingsPage::OPTION_NAME, []);

        if (! is_array($options)) {
            $options = [];
        }

        if (! empty($options['project_id'])) {
            $options['project_id'] = '';
            update_option(SettingsPage::OPTION_NAME, $options);
        }

        update_option(self::NOTICE_OPTION, '1', false);
    }

    public static function hasDeletedProjectNotice(): bool
    {
        return (bool) get_option(self::NOTICE_OPTION, false);
    }

    public static function clearDeletedProjectNotice(): void
    {
        delete_option(self::NOTICE_OPTION);
    }
}
