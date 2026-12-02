<?php

namespace App\Services\AI\Providers;

use App\Services\AI\TranscriptionProvider;
use Illuminate\Support\Facades\Http;

class GeminiAudioProvider implements TranscriptionProvider
{
    public function __construct(
        protected string $apiKey,
        protected string $model,
    ) {}

    public function name(): string
    {
        return 'Gemini Audio (' . $this->model . ')';
    }

    public function transcribe(string $audioPath, string $language): array
    {
        $mime = mime_content_type($audioPath) ?: 'audio/wav';
        $b64 = base64_encode((string) file_get_contents($audioPath));

        $prompt = "Transcribe the attached audio (language hint: {$language}). "
            . "Return STRICT JSON only, no prose, in this shape: "
            . '{"segments":[{"start_ms":0,"end_ms":1000,"text":"..."}]}';

        $res = Http::withOptions(['verify' => false])
            ->withQueryParameters(['key' => $this->apiKey])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent", [
                'contents' => [[
                    'parts' => [
                        ['text' => $prompt],
                        ['inline_data' => ['mime_type' => $mime, 'data' => $b64]],
                    ],
                ]],
                'generationConfig' => ['responseMimeType' => 'application/json'],
            ]);

        if (!$res->successful()) {
            throw new \RuntimeException('Gemini audio error: ' . ($res->json('error.message') ?? $res->status()));
        }

        $text = $res->json('candidates.0.content.parts.0.text');
        $json = $this->extractJson((string) $text);
        $segments = $json['segments'] ?? null;
        if (!is_array($segments) || empty($segments)) {
            throw new \RuntimeException('Gemini returned no segments');
        }

        $out = [];
        $idx = 0;
        foreach ($segments as $s) {
            if (!isset($s['text'])) continue;
            $out[] = [
                'idx' => $idx++,
                'start_ms' => (int) ($s['start_ms'] ?? 0),
                'end_ms' => (int) ($s['end_ms'] ?? 0),
                'text' => trim((string) $s['text']),
            ];
        }
        if (empty($out)) {
            throw new \RuntimeException('Gemini returned invalid segments');
        }
        return $out;
    }

    protected function extractJson(string $text): array
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false) return [];
        $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
        return is_array($decoded) ? $decoded : [];
    }
}
