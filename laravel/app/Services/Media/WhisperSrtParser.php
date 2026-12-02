<?php

namespace App\Services\Media;

class WhisperSrtParser
{
    /**
     * Parse SRT content into segments: [{idx,start_ms,end_ms,text}] with contiguous idx.
     */
    public function parse(string $srt): array
    {
        $srt = str_replace(["\r\n", "\r"], "\n", trim($srt));
        $blocks = preg_split("/\n\s*\n/", $srt) ?: [];
        $segments = [];
        $idx = 0;

        foreach ($blocks as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn($l) => $l !== ''));
            if (count($lines) < 2) {
                continue;
            }
            // First line may be the numeric index; find the timing line.
            $timingIndex = null;
            foreach ($lines as $i => $line) {
                if (str_contains($line, '-->')) {
                    $timingIndex = $i;
                    break;
                }
            }
            if ($timingIndex === null) {
                continue;
            }
            $timing = $lines[$timingIndex];
            if (!preg_match('/(\d{1,2}):(\d{2}):(\d{2})[,.](\d{1,3})\s*-->\s*(\d{1,2}):(\d{2}):(\d{2})[,.](\d{1,3})/', $timing, $m)) {
                continue;
            }
            $start = $this->toMs($m[1], $m[2], $m[3], $m[4]);
            $end = $this->toMs($m[5], $m[6], $m[7], $m[8]);
            $text = trim(implode(' ', array_slice($lines, $timingIndex + 1)));
            if ($text === '') {
                continue;
            }
            $segments[] = ['idx' => $idx++, 'start_ms' => $start, 'end_ms' => $end, 'text' => $text];
        }

        return $segments;
    }

    protected function toMs(string $h, string $m, string $s, string $ms): int
    {
        $ms = str_pad($ms, 3, '0');
        return ((int) $h * 3600 + (int) $m * 60 + (int) $s) * 1000 + (int) $ms;
    }
}
