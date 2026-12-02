<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'avatar',
        'registration_no',
        'stage',
        'is_forever_free',
        'trial_ends_at',
        'trial_denied',
        'ai_consent_at',
        'role',
        'is_disabled',
        'ip_address',
        'device_id',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'registration_no' => 'integer',
            'is_forever_free' => 'boolean',
            'trial_ends_at' => 'datetime',
            'trial_denied' => 'boolean',
            'ai_consent_at' => 'datetime',
            'is_disabled' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', 'active')
            ->where('ends_at', '>', now())
            ->latest('ends_at');
    }

    public function getActiveSocialAccounts()
    {
        return $this->socialAccounts()->active()->get();
    }

    public function getSocialAccount(string $provider): ?SocialAccount
    {
        return $this->socialAccounts()->active()->provider($provider)->first();
    }

    public function youtubeChannels(): HasMany
    {
        return $this->hasMany(YouTubeChannel::class);
    }

    public function youtubeVideos(): HasMany
    {
        return $this->hasMany(YouTubeVideo::class);
    }

    public function youtubeSyncLogs(): HasMany
    {
        return $this->hasMany(YouTubeSyncLog::class);
    }

    public function hasActiveAccess(): bool
    {
        if ($this->is_disabled) {
            return false;
        }

        if ($this->is_forever_free) {
            return true;
        }

        if ($this->trial_ends_at && $this->trial_ends_at->isFuture()) {
            return true;
        }

        return $this->activeSubscription()->exists();
    }

    public function getAccessStatus(): string
    {
        if ($this->is_disabled) {
            return 'disabled';
        }

        if ($this->is_forever_free) {
            return 'beta - free forever';
        }

        if ($this->trial_ends_at) {
            if ($this->trial_ends_at->isFuture()) {
                $days = now()->diffInDays($this->trial_ends_at, false);
                return "trial ends in {$days} day(s)";
            }
            return 'trial ended';
        }

        if ($this->activeSubscription()->exists()) {
            $sub = $this->activeSubscription()->first();
            return "{$sub->plan} plan active";
        }

        return 'no access';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}