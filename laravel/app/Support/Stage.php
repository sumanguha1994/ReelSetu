<?php

namespace App\Support;

class Stage
{
    public static function for(int $registrationNo): array
    {
        if ($registrationNo >= 1 && $registrationNo <= 9) {
            return [
                'stage' => 'beta',
                'is_forever_free' => true,
                'trial_ends_at' => null,
            ];
        }

        if ($registrationNo >= 10 && $registrationNo <= 49) {
            return [
                'stage' => 'early',
                'is_forever_free' => false,
                'trial_ends_at' => now()->addDays(30),
            ];
        }

        if ($registrationNo >= 50 && $registrationNo <= 99) {
            return [
                'stage' => 'stable',
                'is_forever_free' => false,
                'trial_ends_at' => now()->addDays(13),
            ];
        }

        // 100 and above
        return [
            'stage' => 'scalable',
            'is_forever_free' => false,
            'trial_ends_at' => now()->addDays(5),
        ];
    }

    public static function getStageLabel(string $stage, bool $isForeverFree, ?\Illuminate\Support\Carbon $trialEndsAt): string
    {
        if ($isForeverFree) {
            return 'Beta - Free forever';
        }

        if ($trialEndsAt) {
            if ($trialEndsAt->isFuture()) {
                $days = now()->diffInDays($trialEndsAt, false);
                return "Trial ends in {$days} day(s)";
            }
            return 'Trial ended';
        }

        return ucfirst($stage);
    }
}