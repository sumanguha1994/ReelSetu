<?php

namespace App\Services;

use App\Models\Post;
use App\Models\User;

class SubscriptionStatusService
{
    public function for(User $user): array
    {
        $userCount = User::count();
        $stage = $this->stageFor($userCount);

        $access = $stage['access'] ?? null;
        $freeForever = $access === 'free_forever';

        $daysLeft = null;
        if ($freeForever) {
            $daysLeft = 'free_forever';
        } elseif ($user->trial_ends_at) {
            $daysLeft = $user->trial_ends_at->isFuture()
                ? max(0, (int) now()->diffInDays($user->trial_ends_at, false))
                : 0;
        } else {
            $daysLeft = 0;
        }

        $videosUsed = Post::where('user_id', $user->id)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $planVideos = (int) (config('plans.plans.monthly.videos') ?? 30);
        $videosAllowed = $freeForever ? 'unlimited' : $planVideos;

        return [
            'registration_no' => str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'user_count' => $userCount,
            'stage' => $stage['name'] ?? 'Beta',
            'stage_range' => $this->rangeLabel($stage),
            'days_left' => $daysLeft,
            'videos_used' => $videosUsed,
            'videos_allowed' => $videosAllowed,
            'daily_limit' => (int) config('youtube.daily_upload_limit', 5),
        ];
    }

    public function stageFor(int $count): array
    {
        foreach ((array) config('plans.stages', []) as $stage) {
            $min = (int) ($stage['min'] ?? 1);
            $max = $stage['max'] ?? null;
            if ($count >= $min && ($max === null || $count <= (int) $max)) {
                return $stage;
            }
        }
        $stages = (array) config('plans.stages', []);
        return end($stages) ?: ['name' => 'Beta', 'min' => 1, 'max' => null, 'access' => 'free_forever'];
    }

    protected function rangeLabel(array $stage): string
    {
        $min = $stage['min'] ?? 1;
        $max = $stage['max'] ?? null;
        return $max === null ? $min . '+' : $min . '-' . $max;
    }
}
