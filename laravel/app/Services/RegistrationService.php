<?php

namespace App\Services;

use App\Models\AbuseEvent;
use App\Models\Counter;
use App\Models\User;
use App\Support\Stage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RegistrationService
{
    public function registerGoogleUser(array $googleUser, ?string $ipAddress = null, ?string $deviceId = null): User
    {
        return DB::transaction(function () use ($googleUser, $ipAddress, $deviceId) {
            // Get and increment registration counter with lock
            $counter = Counter::where('key', 'user_registration')
                ->lockForUpdate()
                ->firstOrFail();

            $registrationNo = $counter->value + 1;
            $counter->increment('value');

            // Determine stage and trial
            $stageData = Stage::for($registrationNo);
            $isForeverFree = $stageData['is_forever_free'];
            $trialEndsAt = $stageData['trial_ends_at'];

            // Check for abuse
            $abuseWarnings = $this->checkAbuse($ipAddress, $deviceId);

            // If cookie/device abuse, deny trial
            $trialDenied = false;
            if ($abuseWarnings['cookie_reuse'] || $abuseWarnings['device_reuse']) {
                $trialDenied = true;
                $trialEndsAt = null;
                $isForeverFree = false;
            }

            // Check if admin
            $adminEmails = array_map('trim', explode(',', env('ADMIN_EMAILS', '')));
            $isAdmin = in_array(strtolower($googleUser['email']), array_map('strtolower', $adminEmails));

            // Create user
            $user = User::create([
                'name' => $googleUser['name'] ?? 'User',
                'email' => $googleUser['email'],
                'password' => null, // Google-only auth
                'google_id' => $googleUser['id'],
                'avatar' => $googleUser['avatar'] ?? null,
                'registration_no' => $registrationNo,
                'stage' => $stageData['stage'],
                'is_forever_free' => $isForeverFree,
                'trial_ends_at' => $trialEndsAt,
                'trial_denied' => $trialDenied,
                'role' => $isAdmin ? 'admin' : 'user',
                'is_disabled' => false,
                'ip_address' => $ipAddress,
                'device_id' => $deviceId,
                'last_login_at' => now(),
            ]);

            // Log abuse events if any
            if ($abuseWarnings['ip_reuse']) {
                AbuseEvent::create([
                    'user_id' => $user->id,
                    'type' => 'ip_reuse',
                    'ip_address' => $ipAddress,
                    'device_id' => $deviceId,
                    'details' => ['message' => 'IP was used for a free trial before'],
                ]);
            }

            if ($abuseWarnings['cookie_reuse']) {
                AbuseEvent::create([
                    'user_id' => $user->id,
                    'type' => 'cookie_reuse',
                    'ip_address' => $ipAddress,
                    'device_id' => $deviceId,
                    'details' => ['message' => 'Browser was used for a free trial before'],
                ]);
            }

            if ($abuseWarnings['device_reuse']) {
                AbuseEvent::create([
                    'user_id' => $user->id,
                    'type' => 'device_reuse',
                    'ip_address' => $ipAddress,
                    'device_id' => $deviceId,
                    'details' => ['message' => 'Device was used for a free trial before'],
                ]);
            }

            return $user;
        });
    }

    protected function checkAbuse(?string $ipAddress, ?string $deviceId): array
    {
        $warnings = [
            'ip_reuse' => false,
            'cookie_reuse' => false,
            'device_reuse' => false,
        ];

        // Check IP reuse: if another user with same IP has ended access
        if ($ipAddress) {
            $ipReuseUser = User::where('ip_address', $ipAddress)
                ->where('id', '!=', null) // placeholder
                ->where(function ($query) {
                    $query->where('is_forever_free', false)
                        ->where(function ($q) {
                            $q->where('trial_ends_at', '<', now())
                                ->orWhere('trial_denied', true);
                        });
                })
                ->exists();

            if ($ipReuseUser) {
                $warnings['ip_reuse'] = true;
            }
        }

        // Check device/cookie reuse: if device_id matches a user whose access ended
        if ($deviceId) {
            $deviceReuseUser = User::where('device_id', $deviceId)
                ->where(function ($query) {
                    $query->where('is_forever_free', false)
                        ->where(function ($q) {
                            $q->where('trial_ends_at', '<', now())
                                ->orWhere('trial_denied', true);
                        });
                })
                ->first();

            if ($deviceReuseUser) {
                $warnings['device_reuse'] = true;
            }
        }

        return $warnings;
    }
}