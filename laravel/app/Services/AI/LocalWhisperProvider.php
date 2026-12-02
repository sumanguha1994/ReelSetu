<?php

namespace App\Services\AI;

use App\Services\Media\WhisperSrtParser;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class LocalWhisperProvider implements TranscriptionProvider
{
    public function __construct(
        protected ?string $modelPath = null,
        protected string $ffmpeg = 'ffmpeg',
    ) {
        $this->modelPath = $modelPath ?: config('media.whisper_model');
    }

    public function name(): string
    {
        return 'Local Whisper';
    }

    public function transcribe(string $audioPath, string $language): array
    {
        if (!$this->modelPath || !is_file($this->modelPath)) {
            throw new \RuntimeException('Whisper model not installed');
        }
        if (!is_file($audioPath)) {
            throw new \RuntimeException('Audio file not found');
        }

        $outSrt = $audioPath . '.srt';
        $lang = $language ?: 'auto';

        // Use the whisper filter with destination + srt format.
        $filter = sprintf(
            'whisper=model=%s:language=%s:use_gpu=false:format=srt:destination=%s',
            $this->escapeFilterPath($this->modelPath),
            $lang,
            $this->escapeFilterPath($outSrt)
        );

        $process = new Process([$this->ffmpeg, '-y', '-i', $audioPath, '-af', $filter, '-f', 'null', '-']);
        $process->setTimeout(600);
        $process->run();

        if (!is_file($outSrt)) {
            Log::warning('Whisper produced no SRT', ['error' => $process->getErrorOutput()]);
            throw new \RuntimeException('Whisper transcription failed');
        }

        $srt = (string) file_get_contents($outSrt);
        @unlink($outSrt);

        return (new WhisperSrtParser())->parse($srt);
    }

    protected function escapeFilterPath(string $path): string
    {
        // FFmpeg filter values: escape backslashes and colons.
        return str_replace(['\\', ':'], ['/', '\\:'], $path);
    }
}
