<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal client for the Nepvox AI text-to-speech API
 * (https://nepvox.com/api-docs).
 *
 * The shop owner creates an API key in their Nepvox account
 * (Settings > API keys) and pastes it into Admin > Settings. The key is
 * sent as a Bearer token; nothing is sent to Nepvox unless a key is set.
 */
class NepvoxClient
{
    public function __construct(
        private string $apiKey,
        private ?string $baseUrl = null,
    ) {
        $this->baseUrl = rtrim($baseUrl ?? (string) config('services.nepvox.url', 'https://nepvox.com/api'), '/');
    }

    /**
     * Turn text into speech. Returns the URL of the generated audio.
     *
     * POST /tts  text, voice (a ShortName from GET /voices), userVoiceName
     * -> { status: true, data: { audio_url, conversion_id, text } }
     */
    public function textToSpeech(string $text, string $voice, string $name): string
    {
        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->asForm()
            ->timeout((int) config('services.nepvox.timeout', 120))
            ->post($this->baseUrl.'/tts', [
                'text' => $text,
                'voice' => $voice,
                'userVoiceName' => mb_substr($name, 0, 255),
            ]);

        $audioUrl = $response->json('data.audio_url');

        if (! $response->successful() || ! is_string($audioUrl) || ! str_starts_with($audioUrl, 'https://')) {
            throw new RuntimeException('Nepvox text-to-speech failed: HTTP '.$response->status().' '.mb_substr((string) $response->json('message', ''), 0, 200));
        }

        return $audioUrl;
    }
}
