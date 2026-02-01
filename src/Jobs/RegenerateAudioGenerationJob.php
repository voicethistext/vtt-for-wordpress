<?php

namespace Jeffreyvr\VTTForWordpress\Jobs;

use Jeffreyvr\VTTForWordpress\Admin\Settings;
use Jeffreyvr\VTTForWordpress\Client\Api;
use Jeffreyvr\VTTForWordpress\Transformers\PostContentToTTSContent;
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
        $client = new Api(Settings::get('api.api_key'));

        $post = get_post($this->postId);
        $title = get_the_title($this->postId);

        $content = (new PostContentToTTSContent($post->post_content))
            ->transform();

        // Prepend title to content
        $text = $title . "\n\n" . $content;

        // Delete old generation ID so we can create a new one
        $oldGenerationId = $this->getGenerationId();
        delete_post_meta($this->postId, '_vtt_generation_id');

        $payload = [
            'text' => $text,
            'voice_id' => Settings::get('player.audio_generation.voice_id'),
            'generate_transcript' => Settings::get('player.audio_generation.generate_transcript') ? true : false,
        ];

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

        if ($response->status() !== 200 && $response->status() !== 201) {
            update_post_meta($this->postId, '_vtt_error', $response->status().': '.$response->message());
            // Restore old generation ID on failure
            update_post_meta($this->postId, '_vtt_generation_id', $oldGenerationId);

            return;
        }

        $data = $response->json();

        if (isset($data['data']['id'])) {
            update_post_meta($this->postId, '_vtt_generation_id', $data['data']['id']);
            update_post_meta($this->postId, '_vtt_generation_status', $data['data']['status'] ?? 'pending');
        } elseif (isset($data['id'])) {
            update_post_meta($this->postId, '_vtt_generation_id', $data['id']);
            update_post_meta($this->postId, '_vtt_generation_status', $data['status'] ?? 'pending');
        }

        update_post_meta($this->postId, '_vtt_audio_regenerated_at', time());
    }
}
