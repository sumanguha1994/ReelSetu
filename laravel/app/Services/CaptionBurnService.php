<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class CaptionBurnService
{
    protected string $ffmpeg = 'ffmpeg';
    protected string $ffprobe = 'ffprobe';
    protected string $tempDir;

    public function __construct()
    {
        $this->tempDir = storage_path('app/caption-temp');
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }
    }

    public function burn(string $videoPath, string $caption, string $style, string $language): string
    {
        $caption = trim($caption);
        if ($caption === '') {
            return $videoPath;
        }

        try {
            $token = uniqid('cap_', true);
            $workDir = $this->tempDir . DIRECTORY_SEPARATOR . $token;
            mkdir($workDir, 0755, true);

            $font = $this->fontForLanguage($language);
            $fontPath = $this->copyFont($font, $workDir);

            $duration = $this->duration($videoPath);
            $videoWidth = $this->width($videoPath);
            $segments = $this->segments($caption, $style);
            $filters = [];

            foreach ($segments as $i => $segment) {
                $file = $workDir . DIRECTORY_SEPARATOR . "seg_{$i}.txt";
                file_put_contents($file, $segment);

                $start = $duration * $i / count($segments);
                $end = $duration * ($i + 1) / count($segments);

                $filters[] = $this->drawFilter(
                    "seg_{$i}.txt",
                    $fontPath,
                    $style,
                    $start,
                    $end,
                    $videoWidth
                );
            }

            $output = $workDir . DIRECTORY_SEPARATOR . 'out.mp4';

            $command = [
                $this->ffmpeg, '-y', '-loglevel', 'error',
                '-i', $videoPath,
                '-vf', implode(',', $filters),
                '-c:a', 'copy',
                '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23',
                '-pix_fmt', 'yuv420p',
                '-movflags', '+faststart',
                $output,
            ];

            $process = new Process($command, $workDir);
            $process->setTimeout(null);
            $process->run();

            if (!$process->isSuccessful()) {
                Log::error('Caption burn failed', [
                    'error' => $process->getErrorOutput(),
                    'style' => $style,
                ]);
                return $videoPath;
            }

            return $output;
        } catch (\Exception $e) {
            Log::error('Caption burn exception', ['error' => $e->getMessage()]);
            return $videoPath;
        }
    }

    protected function drawFilter(string $textFile, string $fontFile, string $style, float $start, float $end, int $videoWidth = 720): string
    {
        $cfg = $this->styleConfig($style);
        $fontSize = min($cfg['size'], max(20, (int) ($videoWidth * 0.062)));

        $parts = [
            "fontfile={$fontFile}",
            "textfile={$textFile}",
            "fontcolor={$cfg['color']}",
            "fontsize={$fontSize}",
            "x=(w-text_w)/2",
            "y=h-text_h-{$cfg['y']}",
        ];

        if ($cfg['border'] > 0) {
            $parts[] = "borderw={$cfg['border']}";
            $parts[] = "bordercolor={$cfg['borderColor']}";
        }

        if ($cfg['shadow'] > 0) {
            $parts[] = "shadowx={$cfg['shadow']}";
            $parts[] = "shadowy={$cfg['shadow']}";
            $parts[] = "shadowcolor={$cfg['shadowColor']}";
        }

        if ($cfg['box']) {
            $parts[] = 'box=1';
            $parts[] = 'boxcolor=' . $cfg['boxColor'];
            $parts[] = 'boxborderw=' . $cfg['boxBorder'];
        }

        if ($cfg['italic']) {
            $parts[] = 'fontcolor_expr=0xFFFFFF';
        }

        if ($cfg['bounce']) {
            $parts[] = 'y=h-text_h-' . $cfg['y'] . '-24*abs(sin(t*3))';
        }

        $parts[] = "enable='between(t," . number_format($start, 2, '.', '') . ',' . number_format($end, 2, '.', '') . ")'";

        $filter = 'drawtext=' . implode(':', $parts);

        if ($cfg['glow']) {
            $glowParts = $parts;
            foreach ($glowParts as $k => $p) {
                if (str_starts_with($p, 'borderw=')) {
                    $glowParts[$k] = 'borderw=14';
                }
                if (str_starts_with($p, 'bordercolor=')) {
                    $glowParts[$k] = 'bordercolor=' . $cfg['glowColor'];
                }
            }
            $filter = 'drawtext=' . implode(':', $glowParts) . ',' . $filter;
        }

        return $filter;
    }

    protected function styleConfig(string $style): array
    {
        $base = [
            'color' => 'white',
            'size' => 52,
            'border' => 3,
            'borderColor' => 'black',
            'shadow' => 0,
            'shadowColor' => 'black@0.6',
            'box' => false,
            'boxColor' => 'black@0.55',
            'boxBorder' => 12,
            'italic' => false,
            'bounce' => false,
            'glow' => false,
            'glowColor' => 'magenta',
            'y' => 90,
        ];

        return match ($style) {
            'Bold Pop' => array_merge($base, [
                'color' => '0xFFE600', 'size' => 74, 'border' => 12, 'borderColor' => 'black', 'y' => 150,
            ]),
            'Word Highlight' => array_merge($base, [
                'color' => '0x052E16', 'size' => 58, 'border' => 0,
                'box' => true, 'boxColor' => '0x22C55E', 'boxBorder' => 10, 'y' => 130,
            ]),
            'Karaoke' => array_merge($base, [
                'color' => '0x34C759', 'size' => 60, 'border' => 7, 'borderColor' => 'black', 'y' => 130,
            ]),
            'Neon Glow' => array_merge($base, [
                'color' => '0xFFFFFF', 'size' => 60, 'border' => 4, 'borderColor' => '0xFF00FF',
                'glow' => true, 'glowColor' => '0x00FFFF', 'y' => 130,
            ]),
            'Boxed' => array_merge($base, [
                'color' => '0xFFFFFF', 'size' => 52, 'border' => 0,
                'box' => true, 'boxColor' => 'black@0.65', 'boxBorder' => 14, 'y' => 110,
            ]),
            default => $base,
        };
    }

    protected function fontForLanguage(string $language): string
    {
        return match ($language) {
            'Hindi', 'Bengali' => 'Nirmala.ttc',
            default => 'arialbd.ttf',
        };
    }

    protected function copyFont(string $font, string $workDir): string
    {
        $source = 'C:\\Windows\\Fonts\\' . $font;
        $dest = $workDir . DIRECTORY_SEPARATOR . $font;
        if (file_exists($source)) {
            copy($source, $dest);
            return $font;
        }
        return 'Arial';
    }

    protected function segments(string $caption, string $style): array
    {
        $words = preg_split('/\s+/u', $caption, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (empty($words)) {
            return [$caption];
        }

        $perSegment = match ($style) {
            'Word Highlight', 'Karaoke' => 2,
            default => 5,
        };

        $chunks = array_chunk($words, $perSegment);
        if (count($chunks) > 12) {
            $chunks = array_chunk($words, (int) ceil(count($words) / 12));
        }

        return array_map(function ($chunk) use ($style) {
            $text = implode(' ', $chunk);
            return $style === 'Bold Pop' ? mb_strtoupper($text) : $text;
        }, $chunks);
    }

    protected function duration(string $videoPath): float
    {
        $process = new Process([
            $this->ffprobe, '-v', 'error',
            '-show_entries', 'format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=1',
            $videoPath,
        ]);
        $process->run();
        $duration = (float) trim($process->getOutput());
        return $duration > 0 ? $duration : 10.0;
    }

    protected function width(string $videoPath): int
    {
        $process = new Process([
            $this->ffprobe, '-v', 'error',
            '-select_streams', 'v:0',
            '-show_entries', 'stream=width',
            '-of', 'default=noprint_wrappers=1:nokey=1',
            $videoPath,
        ]);
        $process->run();
        $width = (int) trim($process->getOutput());
        return $width > 0 ? $width : 720;
    }

    public function cleanup(string $path): void
    {
        $dir = dirname($path);
        if (str_starts_with($dir, $this->tempDir) && is_dir($dir)) {
            $this->deleteDirectory($dir);
        }
    }

    protected function deleteDirectory(string $dir): void
    {
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
