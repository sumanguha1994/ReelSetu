<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MediaScaffoldTest extends TestCase
{
    use DatabaseMigrations;

    public function test_media_tables_exist(): void
    {
        foreach (['ai_providers', 'ai_usage', 'caption_jobs', 'caption_segments', 'caption_styles', 'thumbnail_candidates'] as $t) {
            $this->assertTrue(Schema::hasTable($t), "Missing table {$t}");
        }
        $this->assertTrue(Schema::hasColumn('users', 'ai_consent_at'));
    }

    public function test_ai_provider_keys_are_encrypted_and_hidden(): void
    {
        $p = AiProvider::create([
            'name' => 'Claude', 'type' => 'text', 'driver' => 'claude', 'api_key' => 'secret-key-123',
        ]);

        $raw = DB::table('ai_providers')->where('id', $p->id)->value('api_key');
        $this->assertNotSame('secret-key-123', $raw, 'api_key must be encrypted at rest');
        $this->assertSame('secret-key-123', AiProvider::find($p->id)->api_key);
        $this->assertArrayNotHasKey('api_key', AiProvider::find($p->id)->toArray());
    }

    public function test_check_media_command_runs(): void
    {
        $this->artisan('reelsetu:check-media')->assertExitCode(0);
    }
}
