<?php

namespace App\Jobs;

use App\Models\CaptionJob;
use App\Models\CaptionSegment;
use App\Models\User;
use App\Services\AI\LocalWhisperProvider;
use App\Services\AI\ProviderRouter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class ProcessCaptionJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;
    public int $tries = 1;

    public function __construct(public int $jobId) {}

    public function handle(ProviderRouter $router): void
    {
        $job = CaptionJob::find($this->jobId);
        if (!$job) {
            return;
        }

        $lock = Cache::lock('caption-heavy-job', 1);
        if (!$lock->get()) {
            $this->release(15);
            return;
        }

        $tempDir = storage_path('app/media-temp/' . $job->id);
        try {
            $this->ensureDir($tempDir);
            $job->update(['status' => 'processing', 'stage' => 'extracting', 'error' => null]);
            $user = User::find($job->user_id);

            $videoPath = $job->video_path ?: optional($job->post)->video_path;
            if ($job->post && !$job->video_path) {
                $videoPath = Storage::disk('local')->path($job->post->video_path);
            }
            if (!$videoPath || !is_file($videoPath)) {
                $this->fail($job, 'video_missing'); return;
            }

            $duration = $this->probeDuration($videoPath);
            if ($duration > (int) config('media.max_video_duration', 180)) {
                $this->fail($job, 'duration_exceeded'); return;
            }
            $job->update(['duration_seconds' => (int) $duration]);

            // 1) Extract audio 16 kHz mono WAV
            $audio = $tempDir . '/audio.wav';
            $this->run(['ffmpeg', '-y', '-i', $videoPath, '-vn', '-ac', '1', '-ar', '16000', '-f', 'wav', $audio]);

            // 2) Transcribe
            $job->update(['stage' => 'transcribing']);
            $lang = $job->language ?: 'en';
            [$nativeLang, $transliterateTo] = $this->resolveLanguage($lang);
            $consent = (bool) $job->consent;

            $result = $router->transcribe($user, $audio, $nativeLang, $consent);
            $segments = $result['segments'];
            $job->update(['provider_used' => $result['provider']]);

            // 3) Romanize Hinglish/Benglish (requires a text provider)
            if ($transliterateTo) {
                $job->update(['stage' => 'cleaning']);
                $roman = $this->transliterate($router, $user, $segments, $transliterateTo, $consent);
                if ($roman !== null) {
                    $segments = $roman;
                } else {
                    // keep native script; note that romanization needs an AI provider
                    $job->update(['error' => 'romanization_unavailable']);
                }
            }

            // 4) Save segments
            CaptionSegment::where('job_id', $job->id)->delete();
            foreach ($segments as $i => $s) {
                CaptionSegment::create([
                    'job_id' => $job->id,
                    'idx' => $i,
                    'start_ms' => (int) $s['start_ms'],
                    'end_ms' => (int) $s['end_ms'],
                    'text' => (string) $s['text'],
                    'edited' => false,
                ]);
            }

            $job->update(['status' => 'done', 'stage' => 'done']);
        } catch (\Throwable $e) {
            Log::error('Caption job failed', ['job' => $job->id, 'error' => $e->getMessage()]);
            $this->fail($job, $e->getMessage() === 'Whisper model not installed' ? 'whisper_model_missing' : 'pipeline_failed');
        } finally {
            $this->cleanupDir($tempDir);
            optional($lock)->release();
        }
    }

    protected function transliterate(ProviderRouter $router, User $user, array $segments, string $targetLang, bool $consent): ?array
    {
        $data = json_encode(array_map(fn($s, $i) => ['id' => $i, 'text' => $s['text']], $segments, array_keys($segments)));
        $schema = ['segments' => [['id' => 'int', 'text' => 'string']]];
        $task = "Transliterate each segment's text into Roman letters ({$targetLang}) without translating. Keep the same ids and count.";

        $res = $router->completeJson($user, $task, (string) $data, $schema, $consent);
        if (!$res) {
            return null;
        }
        $out = $res['data']['segments'] ?? null;
        if (!is_array($out) || count($out) !== count($segments)) {
            return null; // discard on count mismatch
        }
        $byId = [];
        foreach ($out as $row) {
            if (!isset($row['id'], $row['text'])) {
                return null;
            }
            $byId[(int) $row['id']] = (string) $row['text'];
        }
        if (count($byId) !== count($segments)) {
            return null;
        }
        $mapped = [];
        foreach ($segments as $i => $s) {
            if (!array_key_exists($i, $byId)) {
                return null; // id mismatch -> discard
            }
            $mapped[] = ['start_ms' => $s['start_ms'], 'end_ms' => $s['end_ms'], 'text' => $byId[$i]];
        }
        return $mapped;
    }

    protected function resolveLanguage(string $lang): array
    {
        return match ($lang) {
            'hinglish' => ['hi', 'Hinglish'],
            'benglish' => ['bn', 'Benglish'],
            default => [$lang, null],
        };
    }

    protected function probeDuration(string $path): float
    {
        $process = new Process(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=noprint_wrappers=1:nokey=1', $path]);
        $process->run();
        return (float) trim($process->getOutput());
    }

    protected function run(array $command): void
    {
        $process = new Process($command);
        $process->setTimeout(600);
        $process->run();
        if (!$process->isSuccessful()) {
            throw new \RuntimeException('Media command failed: ' . $process->getErrorOutput());
        }
    }

    protected function fail(CaptionJob $job, string $code): void
    {
        $job->update(['status' => 'failed', 'stage' => null, 'error' => $code]);
    }

    protected function ensureDir(string $dir): void
    {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    protected function cleanupDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $f) {
            if ($f === '.' || $f === '..') continue;
            $p = $dir . DIRECTORY_SEPARATOR . $f;
            is_dir($p) ? $this->cleanupDir($p) : @unlink($p);
        }
        @rmdir($dir);
    }
}
