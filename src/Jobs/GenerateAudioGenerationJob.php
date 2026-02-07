<?php

namespace VoiceThisText\VttForWordPress\Jobs;

use VoiceThisText\VttForWordPress\Admin\SettingsPage;
use VoiceThisText\VttForWordPress\Client\Api;
use VoiceThisText\VttForWordPress\Helpers\ContentHasher;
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
        $client = new Api(SettingsPage::get('api_key'));

        $post = get_post($this->postId);
        $title = get_the_title($this->postId);

        $content = (new PostContentToTTSContent($post->post_content))
            ->transform();

        // Prepend title to content
        $text = "<h1>{$title}</h1>\n" . $content;

        $payload = [
            'text' => $text,
            'provider_id' => SettingsPage::get('provider_id'),
            'voice_id' => SettingsPage::get('voice_id'),
            'generate_transcript' => SettingsPage::get('generate_transcript') ? true : false,
        ];

        // Add model_id if specified
        $modelId = SettingsPage::get('model_id');
        if (!empty($modelId)) {
            $payload['model_id'] = $modelId;
        }

        // Filter out empty values but keep false for generate_transcript
        $payload = array_filter($payload, function ($value, $key) {
            if ($key === 'generate_transcript') {
                return true; // Always include
            }
            return ! empty($value);
        }, ARRAY_FILTER_USE_BOTH);

        $response = $client->post('audio-generations', [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($payload),
        ]);

        update_post_meta($this->postId, '_vtt_audio_generated_at', wp_date('Y-m-d H:i:s'));

        if ($response->isError()) {
            update_post_meta($this->postId, '_vtt_error', 'Request failed: ' . $response->getErrorMessage());

            return;
        }

        if ($response->status() !== 200 && $response->status() !== 201) {
            update_post_meta($this->postId, '_vtt_error', $response->status().': '.$response->message());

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
}
