<?php

namespace App\Services\AI\Providers;

use App\Services\AI\TranscriptionProvider;
use Illuminate\Support\Facades\Http;

class OpenAiAudioProvider implements TranscriptionProvider
{
    public function __construct(
        protected string $apiKey,
        protected string $model = 'whisper-1',
        protected string $baseUrl = 'https://api.openai.com/v1',
    ) {}

    public function name(): string
    {
        return 'OpenAI Audio (' . $this->model . ')';
    }

    public function transcribe(string $audioPath, string $language): array
    {
        $res = Http::withOptions(['verify' => false])
            ->withToken($this->apiKey)
            ->attach('file', file_get_contents($audioPath), basename($audioPath))
            ->post($this->baseUrl . '/audio/transcriptions', [
                'model' => $this->model,
                'response_format' => 'verbose_json',
                'language' => $language ?: null,
            ]);

        if (!$res->successful()) {
            throw new \RuntimeException('OpenAI audio error: ' . ($res->json('error.message') ?? $res->status()));
        }

        $segments = $res->json('segments');
        if (!is_array($segments) || empty($segments)) {
            throw new \RuntimeException('OpenAI returned no segments');
        }

        $out = [];
        $idx = 0;
        foreach ($segments as $s) {
            $out[] = [
                'idx' => $idx++,
                'start_ms' => (int) round(((float) ($s['start'] ?? 0)) * 1000),
                'end_ms' => (int) round(((float) ($s['end'] ?? 0)) * 1000),
                'text' => trim((string) ($s['text'] ?? '')),
            ];
        }
        return $out;
    }
}
