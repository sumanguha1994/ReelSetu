<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SubscriptionStatusService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubscriptionStatusTest extends TestCase
{
    use DatabaseMigrations;

    public function test_stage_resolution_reads_from_config(): void
    {
        $svc = app(SubscriptionStatusService::class);
        $this->assertSame('Beta', $svc->stageFor(5)['name']);
        $this->assertSame('Early', $svc->stageFor(25)['name']);
        $this->assertSame('Stable', $svc->stageFor(60)['name']);
        $this->assertSame('Scalable', $svc->stageFor(150)['name']);
    }

    public function test_status_line_uses_real_data_and_config(): void
    {
        $user = User::factory()->create(['trial_ends_at' => now()->addDays(4)]);

        // 3 posts this month
        for ($i = 0; $i < 3; $i++) {
            DB::table('posts')->insert([
                'user_id' => $user->id,
                'video_path' => 'videos/x.mp4',
                'video_filename' => 'x.mp4',
                'video_size' => 1024,
                'platforms' => json_encode(['youtube']),
                'status' => 'published',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $status = app(SubscriptionStatusService::class)->for($user);

        $this->assertSame(str_pad((string) $user->id, 4, '0', STR_PAD_LEFT), $status['registration_no']);
        $this->assertSame('Beta', $status['stage']); // few users => Beta
        $this->assertSame('free_forever', $status['days_left']); // Beta is free forever
        $this->assertSame(3, $status['videos_used']);
        $this->assertSame((int) config('youtube.daily_upload_limit', 5), $status['daily_limit']);
    }

    public function test_plan_prices_come_from_config_not_hardcoded(): void
    {
        $this->assertSame(15, (int) config('plans.plans.day.price'));
        $this->assertSame(99, (int) config('plans.plans.monthly.price'));
        $this->assertSame(999, (int) config('plans.plans.yearly.price'));
        $this->assertSame('₹', config('plans.currency'));
    }

    public function test_account_status_endpoint_returns_real_status(): void
    {
        $user = User::factory()->create();

        $res = $this->actingAs($user)->getJson('/reelsetu/account/status');
        $res->assertOk();

        $this->assertSame(str_pad((string) $user->id, 4, '0', STR_PAD_LEFT), $res->json('registration_no'));
        $this->assertSame((int) config('youtube.daily_upload_limit', 5), $res->json('daily_limit'));
        $this->assertArrayHasKey('videos_used', $res->json());
    }
}
