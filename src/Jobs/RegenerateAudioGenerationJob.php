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

class RegenerateAudioGenerationJob implements Jobable
{
    use IsJob, Schedulable, Dispatchable;

    public function __construct(public int $postId)
    {
        //
    }

    public function getGenerationId()
    {
        return get_post_meta($this->postId, '_vtt_generation_id', true);
    }

    public function before()
    {
        if (empty($this->getGenerationId())) {
            $this->cancel();
        }
    }

    public function handle()
    {
        $client = new Api(SettingsPage::get('api_key'));

        $post = get_post($this->postId);
        $title = get_the_title($this->postId);

        $content = (new PostContentToTTSContent($post->post_content))
            ->transform();

        // Prepend title to content
        $text = "<h1>{$title}</h1>\n" . $content;

        $generationId = $this->getGenerationId();

        $payload = ProjectAssignment::applyToPayload([
            'text' => $text,
        ]);

        // Use PUT to update existing generation (keeps same UUID/embed URL)
        $response = $this->putGeneration($client, $generationId, $payload);

        // Deleted/invalid project must not block regeneration: clear and retry without project_id.
        if (
            ProjectAssignment::responseHasInvalidProject($response)
            && ! empty($payload['project_id'])
        ) {
            ProjectAssignment::clearAndFlagNotice();
            unset($payload['project_id']);
            $response = $this->putGeneration($client, $generationId, $payload);
        }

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

        // Update status to pending since audio is being regenerated
        update_post_meta($this->postId, '_vtt_generation_status', $data['data']['status'] ?? 'pending');
        update_post_meta($this->postId, '_vtt_audio_regenerated_at', time());
        ContentHasher::store($this->postId);
    }

    private function putGeneration(Api $client, string $generationId, array $payload): Response
    {
        return $client->put('audio-generations/' . $generationId, [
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
