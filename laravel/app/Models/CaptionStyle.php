<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaptionStyle extends Model
{
    protected $table = 'caption_styles';

    protected $fillable = ['user_id', 'name', 'settings'];

    protected $casts = ['settings' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
