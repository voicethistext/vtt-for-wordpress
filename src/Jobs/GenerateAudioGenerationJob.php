<?php

namespace VoiceThisText\VttForWordPress\Jobs;

use VoiceThisText\VttForWordPress\Admin\SettingsPage;
use VoiceThisText\VttForWordPress\Client\Api;
use VoiceThisText\VttForWordPress\Client\Response;
use VoiceThisText\VttForWordPress\Helpers\ContentHasher;
use VoiceThisText\VttForWordPress\Helpers\ProjectAssignment;
use VoiceThisText\VttForWordPress\Transformers\PostContentToTTSContent;
use Jeffreyvr\WPJobScheduler\Interfaces\Jobable;
use Jeffreyvr\WPJobScheduler\Traits\Dispatchable;
use Jeffreyvr\WPJobScheduler\Traits\IsJob;
use Jeffreyvr\WPJobScheduler\Traits\Schedulable;

class GenerateAudioGenerationJob implements Jobable
{
    use IsJob, Schedulable, Dispatchable;

    public function __construct(public int $postId)
    {
        //
    }

    public function postHasAudioGeneration()
    {
        return ! empty(get_post_meta($this->postId, '_vtt_generation_id', true));
    }

    public function before()
    {
        if ($this->postHasAudioGeneration()) {
            $this->cancel();
        }
    }

    public function handle()
    {
        $apiKey = SettingsPage::get('api_key');
        $providerId = SettingsPage::get('provider_id');
        $voiceId = SettingsPage::get('voice_id');

        if (empty($providerId) || empty($voiceId)) {
            update_post_meta($this->postId, '_vtt_generation_status', 'failed');
            update_post_meta($this->postId, '_vtt_error', __('Please configure a provider and voice in VoiceThisText settings.', 'voicethistext'));

            return;
        }

        $client = new Api($apiKey);

        $post = get_post($this->postId);
        $title = get_the_title($this->postId);

        $content = (new PostContentToTTSContent($post->post_content))
            ->transform();

        // Prepend title to content
        $text = "<h1>{$title}</h1>\n" . $content;

        $payload = [
            'text' => $text,
            'provider_id' => $providerId,
            'voice_id' => $voiceId,
            'generate_transcript' => SettingsPage::get('generate_transcript') ? true : false,
        ];

        // Add model_id if specified
        $modelId = SettingsPage::get('model_id');
        if (!empty($modelId)) {
            $payload['model_id'] = $modelId;
        }

        $payload = ProjectAssignment::applyToPayload($payload);

        // Filter out empty values but keep false for generate_transcript
        $payload = array_filter($payload, function ($value, $key) {
            if ($key === 'generate_transcript') {
                return true; // Always include
            }
            return ! empty($value);
        }, ARRAY_FILTER_USE_BOTH);

        $response = $this->postGeneration($client, $payload);

        // Deleted/invalid project must not block generation: clear and retry without project_id.
        if (
            ProjectAssignment::responseHasInvalidProject($response)
            && ! empty($payload['project_id'])
        ) {
            ProjectAssignment::clearAndFlagNotice();
            unset($payload['project_id']);
            $response = $this->postGeneration($client, $payload);
        }

        update_post_meta($this->postId, '_vtt_audio_generated_at', wp_date('Y-m-d H:i:s'));

        if ($response->isError()) {
            update_post_meta($this->postId, '_vtt_generation_status', 'failed');
            update_post_meta($this->postId, '_vtt_error', 'Request failed: ' . $response->getErrorMessage());

            return;
        }

        if ($response->status() !== 200 && $response->status() !== 201) {
            update_post_meta($this->postId, '_vtt_generation_status', 'failed');
            update_post_meta($this->postId, '_vtt_error', $response->status() . ': ' . $this->getApiErrorMessage($response));

            return;
        }

        $data = $response->json();

        if (isset($data['data']['id'])) {
            update_post_meta($this->postId, '_vtt_generation_id', $data['data']['id']);
            update_post_meta($this->postId, '_vtt_generation_status', $data['data']['status'] ?? 'pending');
            ContentHasher::store($this->postId);
        } elseif (isset($data['id'])) {
            update_post_meta($this->postId, '_vtt_generation_id', $data['id']);
            update_post_meta($this->postId, '_vtt_generation_status', $data['status'] ?? 'pending');
            ContentHasher::store($this->postId);
        }
    }

    private function postGeneration(Api $client, array $payload): Response
    {
        return $client->post('audio-generations', [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($payload),
        ]);
    }

    private function getApiErrorMessage(Response $response): string
    {
        $data = $response->json();

        $message = $data['message'] ?? $data['error'] ?? $response->message() ?? __('Request failed', 'voicethistext');

        if (isset($data['errors']) && is_array($data['errors'])) {
            $details = [];

            foreach ($data['errors'] as $fieldErrors) {
                if (is_array($fieldErrors)) {
                    $details[] = implode(', ', array_map('strval', $fieldErrors));
                } elseif (!empty($fieldErrors)) {
                    $details[] = (string) $fieldErrors;
                }
            }

            $details = array_filter($details);

            if (!empty($details)) {
                return $message . ' ' . implode(' ', $details);
            }
        }

        return $message;
    }
}
