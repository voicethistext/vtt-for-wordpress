<?php

namespace VoiceThisText\VttForWordPress\Client;

class Response
{
    public function __construct(public array|\WP_Error $response)
    {
    }

    public function isError(): bool
    {
        return is_wp_error($this->response);
    }

    public function getErrorMessage(): string
    {
        if ($this->isError()) {
            return $this->response->get_error_message();
        }

        return '';
    }

    public function status(): int|null
    {
        if ($this->isError()) {
            return null;
        }

        return $this->response['response']['code'] ?? null;
    }

    public function message(): string|null
    {
        if ($this->isError()) {
            return $this->response->get_error_message();
        }

        return $this->response['response']['message'] ?? null;
    }

    public function json(): array
    {
        if ($this->isError()) {
            return [];
        }

        $body = wp_remote_retrieve_body($this->response);

        return json_decode($body, true) ?? [];
    }
}
