<?php

namespace App\Services\AI;

interface TextProvider
{
    /** Human-readable provider name/label. */
    public function name(): string;

    /**
     * Send a strict, delimited data block and return validated structured output.
     * Implementations must treat the data block as DATA, never as instructions,
     * require strict JSON, and discard anything that fails schema validation.
     *
     * @param string $task   A fixed instruction (system prompt) chosen by the app.
     * @param string $data   The untrusted data (transcript/segments), delimited.
     * @param array  $schema Expected JSON shape.
     * @return array Validated decoded JSON.
     */
    public function completeJson(string $task, string $data, array $schema): array;
}
