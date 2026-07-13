<?php

namespace VoiceThisText\VttForWordPress\Client;

class Api
{
    public $response = null;

    public string $url;

    public function __construct(public string $apiKey, public array $args = ['timeout' => 15])
    {
        // Use development URL when WordPress is in development mode
        if (wp_get_environment_type() === 'development' || wp_get_environment_type() === 'local') {
            $this->url = defined('VTT_API_URL') ? esc_url(VTT_API_URL) : 'https://voicethistext.test/api/v1/';
            // Disable SSL verification in development
            $this->args['sslverify'] = false;
        } else {
            $this->url = 'https://voicethistext.com/api/v1/';
        }

        $this->args = array_merge_recursive($this->args, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Accept' => 'application/json',
            ],
        ]);
    }

    public function get(string $endpoint, array $args = []): Response
    {
        return $this->execute($endpoint, array_merge_recursive(['method' => 'GET'], $args));
    }

    public function post(string $endpoint, array $args = []): Response
    {
        return $this->execute($endpoint, array_merge_recursive(['method' => 'POST'], $args));
    }

    public function delete(string $endpoint, array $args = []): Response
    {
        return $this->execute($endpoint, array_merge_recursive(['method' => 'DELETE'], $args));
    }

    public function put(string $endpoint, array $args = []): Response
    {
        return $this->execute($endpoint, array_merge_recursive(['method' => 'PUT'], $args));
    }

    public function execute(string $endpoint, array $args = []): Response
    {
        $endpoint = ltrim($endpoint, '/');

        $request = wp_remote_request("{$this->url}{$endpoint}", array_merge_recursive($this->args, $args));

        return new Response($request);
    }

    /**
     * Get the base URL (without /api/v1/) for embed codes
     */
    public static function getBaseUrl(): string
    {
        if (wp_get_environment_type() === 'development' || wp_get_environment_type() === 'local') {
            return 'https://voicethistext.test';
        }

        return 'https://voicethistext.com';
    }

    /**
     * Get all connected TTS providers
     */
    public function getProviders(): Response
    {
        return $this->get('providers');
    }

    /**
     * Get voices for a specific provider
     */
    public function getProviderVoices(string $providerId): Response
    {
        return $this->get('providers/' . $providerId . '/voices');
    }

    /**
     * Get models for a specific provider
     */
    public function getProviderModels(string $providerId): Response
    {
        return $this->get('providers/' . $providerId . '/models');
    }

    /**
     * Get a generation by UUID
     */
    public function getGeneration(string $generationId): Response
    {
        return $this->get('generations/' . $generationId);
    }

    /**
     * List projects for the authenticated organization.
     */
    public function getProjects(): Response
    {
        return $this->get('projects');
    }

    /**
     * Create a project (name must be unique within the organization).
     *
     * @param  array{name: string, url?: string}  $data
     */
    public function createProject(array $data): Response
    {
        return $this->post('projects', [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode($data),
        ]);
    }
}
