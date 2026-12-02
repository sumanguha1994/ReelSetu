<?php

namespace App\Services\AI;

use App\Models\AiProvider;
use App\Models\AiUsage;
use App\Models\User;
use App\Services\AI\Providers\ClaudeTextProvider;
use App\Services\AI\Providers\GeminiAudioProvider;
use App\Services\AI\Providers\GeminiTextProvider;
use App\Services\AI\Providers\OpenAiAudioProvider;
use App\Services\AI\Providers\OpenAiTextProvider;
use Illuminate\Support\Facades\Log;

class ProviderRouter
{
    /**
     * Transcribe audio with fallback. External providers require consent; local Whisper is always last.
     * @return array{segments: array, provider: string, used_external: bool}
     */
    public function transcribe(User $user, string $audioPath, string $language, bool $consent): array
    {
        $lastError = null;

        foreach ($this->orderedProviders('transcribe', $consent) as $entry) {
            try {
                $segments = $entry['provider']->transcribe($audioPath, $language);
                if (!empty($segments)) {
                    if ($entry['db']) {
                        $this->record($entry['db'], false);
                    }
                    return [
                        'segments' => $segments,
                        'provider' => $entry['provider']->name(),
                        'used_external' => (bool) $entry['db'],
                    ];
                }
            } catch (\Throwable $e) {
                $lastError = $e;
                if ($entry['db']) {
                    $this->record($entry['db'], true);
                }
                Log::warning('Transcription provider failed', ['provider' => $entry['provider']->name()]);
            }
        }

        throw $lastError ?: new \RuntimeException('No transcription provider available');
    }

    /**
     * Run a strict-JSON text task with fallback (requires consent for external providers).
     * @return array{data: array, provider: string}|null
     */
    public function completeJson(User $user, string $task, string $data, array $schema, bool $consent): ?array
    {
        if (!$consent) {
            return null;
        }

        foreach ($this->orderedProviders('text', true) as $entry) {
            try {
                $result = $entry['provider']->completeJson($task, $data, $schema);
                if (is_array($result)) {
                    if ($entry['db']) {
                        $this->record($entry['db'], false);
                    }
                    return ['data' => $result, 'provider' => $entry['provider']->name()];
                }
            } catch (\Throwable $e) {
                if ($entry['db']) {
                    $this->record($entry['db'], true);
                }
                Log::warning('Text provider failed', ['provider' => $entry['provider']->name()]);
            }
        }

        return null;
    }

    /**
     * @return array<int, array{provider: object, db: ?AiProvider}>
     */
    protected function orderedProviders(string $type, bool $consent): array
    {
        $list = [];

        if ($consent) {
            $rows = AiProvider::query()
                ->where('type', $type)
                ->where('enabled', true)
                ->orderBy('priority')
                ->orderBy('id')
                ->get();

            foreach ($rows as $row) {
                if ($type === 'transcribe' && $row->driver === 'claude') {
                    continue; // Claude is text-only
                }
                if (!$this->underLimit($row)) {
                    continue;
                }
                $provider = $this->build($row, $type);
                if ($provider) {
                    $list[] = ['provider' => $provider, 'db' => $row];
                }
            }
        }

        if ($type === 'transcribe') {
            // Local Whisper is always the last resort.
            $list[] = ['provider' => new LocalWhisperProvider(), 'db' => null];
        }

        return $list;
    }

    protected function build(AiProvider $row, string $type): ?object
    {
        $key = $row->api_key;
        if (!$key && $row->driver !== 'whisper_local') {
            return null;
        }

        if ($type === 'transcribe') {
            return match ($row->driver) {
                'openai' => new OpenAiAudioProvider($key, $row->model ?: 'whisper-1'),
                'gemini' => new GeminiAudioProvider($key, $row->model ?: 'gemini-1.5-flash'),
                'whisper_local' => new LocalWhisperProvider($row->model ?: null),
                default => null,
            };
        }

        return match ($row->driver) {
            'claude' => new ClaudeTextProvider($key, $row->model ?: 'claude-3-5-sonnet-latest'),
            'openai' => new OpenAiTextProvider($key, $row->model ?: 'gpt-4o-mini'),
            'gemini' => new GeminiTextProvider($key, $row->model ?: 'gemini-1.5-flash'),
            default => null,
        };
    }

    /**
     * Lightweight connection test for the admin page. Never returns the key.
     */
    public function testProvider(AiProvider $row): array
    {
        try {
            if ($row->type === 'text') {
                $provider = $this->build($row, 'text');
                if (!$provider) {
                    return ['ok' => false, 'message' => 'Missing API key or unsupported driver'];
                }
                $provider->completeJson('Reply ONLY with JSON: {"ok":true}', '{}', ['ok' => 'bool']);
                return ['ok' => true];
            }

            // Transcription providers need real audio; do not fabricate a result.
            return ['ok' => false, 'message' => 'Transcription providers cannot be tested without audio.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    protected function underLimit(AiProvider $row): bool
    {
        if ((int) $row->daily_call_limit <= 0) {
            return true;
        }
        $used = AiUsage::where('provider_id', $row->id)
            ->whereDate('date', now()->toDateString())
            ->value('calls') ?? 0;
        return (int) $used < (int) $row->daily_call_limit;
    }

    protected function record(AiProvider $row, bool $error): void
    {
        try {
            $usage = AiUsage::firstOrCreate(
                ['provider_id' => $row->id, 'date' => now()->toDateString()],
                ['calls' => 0, 'errors' => 0]
            );
            $usage->increment('calls');
            if ($error) {
                $usage->increment('errors');
            }
        } catch (\Throwable $e) {
            // never fail the pipeline because of usage logging
        }
    }
}
