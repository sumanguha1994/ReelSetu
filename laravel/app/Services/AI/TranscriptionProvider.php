<?php

namespace App\Services\AI;

interface TranscriptionProvider
{
    /** Human-readable provider name/label. */
    public function name(): string;

    /**
     * Transcribe an audio file to timestamped segments.
     * @return array<int, array{idx:int,start_ms:int,end_ms:int,text:string}>
     */
    public function transcribe(string $audioPath, string $language): array;
}
