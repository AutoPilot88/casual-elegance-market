<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Telegram user/group that receives order notifications. */
class TelegramRecipient extends Model
{
    protected $fillable = ['name', 'chat_id', 'username', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'last_sent_at' => 'datetime',
        'last_error_at' => 'datetime',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
