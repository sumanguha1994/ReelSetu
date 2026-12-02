<?php

namespace Tests\Unit;

use App\Services\Media\WhisperSrtParser;
use PHPUnit\Framework\TestCase;

class WhisperSrtParserTest extends TestCase
{
    public function test_parses_english_and_indic_text(): void
    {
        $srt = "1\n00:00:01,000 --> 00:00:03,500\nHello world\n\n"
            . "2\n00:00:04,000 --> 00:00:06,000\nনমস্কার বন্ধু\n\n"
            . "3\n00:00:07,000 --> 00:00:09,000\nनमस्ते दोस्त\n";

        $segments = (new WhisperSrtParser())->parse($srt);

        $this->assertCount(3, $segments);
        $this->assertSame(1000, $segments[0]['start_ms']);
        $this->assertSame(3500, $segments[0]['end_ms']);
        $this->assertSame('Hello world', $segments[0]['text']);
        $this->assertSame('নমস্কার বন্ধু', $segments[1]['text']);
        $this->assertSame('नमस्ते दोस्त', $segments[2]['text']);
    }
}
