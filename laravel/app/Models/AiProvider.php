<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class AiProvider extends Model
{
    protected $table = 'ai_providers';

    protected $fillable = [
        'name', 'type', 'driver', 'model', 'api_key', 'priority', 'enabled', 'daily_call_limit', 'cost_note',
    ];

    protected $hidden = ['api_key'];

    protected $casts = [
        'enabled' => 'boolean',
        'priority' => 'integer',
        'daily_call_limit' => 'integer',
    ];

    protected function apiKey(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn($value) => $value ? Crypt::decryptString($value) : null,
            set: fn($value) => $value ? Crypt::encryptString($value) : null,
        );
    }

    public function usage()
    {
        return $this->hasMany(AiUsage::class, 'provider_id');
    }
}
