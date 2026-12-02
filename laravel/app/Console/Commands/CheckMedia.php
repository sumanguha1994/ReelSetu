<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class CheckMedia extends Command
{
    protected $signature = 'reelsetu:check-media';
    protected $description = 'Report FFmpeg/libass/harfbuzz, fonts, Whisper and PHP upload limits for media features';

    public function handle(): int
    {
        $this->info('=== ReelSetu media environment ===');

        // FFmpeg version
        $version = $this->execCmd(['ffmpeg', '-version']);
        $this->line('FFmpeg: ' . ($version ? trim(strtok($version, "\n")) : 'NOT FOUND'));

        // Build config
        $conf = $this->execCmd(['ffmpeg', '-buildconf']);
        $flags = [
            'libass' => 'libass',
            'harfbuzz' => 'libharfbuzz',
            'fribidi' => 'libfribidi',
            'freetype' => 'libfreetype',
            'fontconfig' => 'fontconfig',
            'libx264' => 'libx264',
            'whisper' => 'whisper',
        ];
        foreach ($flags as $label => $flag) {
            $ok = stripos($conf, '--enable-' . $flag) !== false;
            $this->line(sprintf('  %-10s %s', $label, $ok ? 'yes' : 'no'));
        }

        // Fonts
        $this->line('Fonts:');
        $fonts = [
            'Latin (Arial)' => config('media.fonts.latin'),
            'Bengali (Noto Sans Bengali / Hind Siliguri / Nirmala)' => config('media.fonts.bengali'),
            'Devanagari (Noto Sans Devanagari / Nirmala)' => config('media.fonts.hindi'),
        ];
        foreach ($fonts as $label => $path) {
            $this->line(sprintf('  %-60s %s', $label, ($path && file_exists($path)) ? 'found' : 'MISSING'));
        }

        // Whisper
        $whisperBin = config('media.whisper_binary');
        $this->line('Whisper binary: ' . ($whisperBin && file_exists($whisperBin) ? $whisperBin : 'not configured/found'));
        $model = config('media.whisper_model');
        if ($model && is_file($model)) {
            $sizeMb = round(filesize($model) / 1048576, 1);
            $this->line("Whisper model:  FOUND ({$sizeMb} MB) {$model}");
            if (str_ends_with(strtolower($model), '.en')) {
                $this->warn('  WARNING: model filename ends with .en (English-only model).');
            }
        } else {
            $this->line('Whisper model:  MISSING (looked at: ' . ($model ?: 'not configured') . ')');
        }
        $this->line('  Note: this FFmpeg build has the built-in "whisper" filter (--enable-whisper).');

        // PHP limits
        $this->line('PHP:');
        $this->line('  upload_max_filesize = ' . ini_get('upload_max_filesize'));
        $this->line('  post_max_size       = ' . ini_get('post_max_size'));
        $this->line('  max_execution_time  = ' . ini_get('max_execution_time'));

        $this->newLine();
        $this->comment('To complete Step A locally install: Noto Sans Bengali, Hind Siliguri, Noto Sans Devanagari,');
        $this->comment('and a Whisper GGML model (or the whisper CLI). On Oracle Linux install ffmpeg (with libass+harfbuzz) and fonts-noto.');

        return self::SUCCESS;
    }

    protected function execCmd(array $command): string
    {
        try {
            $process = new Process($command);
            $process->setTimeout(15);
            $process->run();
            return $process->getOutput() . $process->getErrorOutput();
        } catch (\Throwable $e) {
            return '';
        }
    }
}
