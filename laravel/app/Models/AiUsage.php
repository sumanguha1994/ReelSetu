<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiUsage extends Model
{
    protected $table = 'ai_usage';

    protected $fillable = ['provider_id', 'date', 'calls', 'errors'];

    protected $casts = ['date' => 'date'];

    public function provider()
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }
}
