<?php

namespace App\Console\Commands;

use App\Jobs\YouTubeSyncJob;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class YouTubeDailySync extends Command
{
    protected $signature = 'youtube:sync-daily';
    protected $description = 'Sync YouTube data for all connected users';

    public function handle(): int
    {
        $users = User::whereHas('socialAccounts', function ($query) {
            $query->where('provider', 'youtube')->where('is_active', true);
        })->get();

        $count = 0;
        foreach ($users as $user) {
            $account = $user->socialAccounts()->active()->provider('youtube')->first();
            if ($account) {
                // Check if we have quota budget
                $todayQuota = \App\Models\YouTubeSyncLog::where('user_id', $user->id)
                    ->whereDate('started_at', today())
                    ->sum('quota_units_used');

                // Daily budget: 8000 units (leave 2000 for manual operations)
                if ($todayQuota >= 8000) {
                    $this->warn("Quota budget exceeded for user {$user->id}, skipping");
                    continue;
                }

                YouTubeSyncJob::dispatch($user->id, null, 'full');
                $count++;
            }
        }

        $this->info("Dispatched sync jobs for {$count} users");
        return Command::SUCCESS;
    }
}