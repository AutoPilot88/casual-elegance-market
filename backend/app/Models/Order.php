<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['number', 'customer_name', 'customer_phone', 'total', 'status', 'comment', 'visitor_id', 'telegram_sent_at'];

    protected $casts = [
        'status' => OrderStatus::class,
        'total' => 'decimal:2',
        'telegram_sent_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (Order $o) {
            if (! $o->number) {
                $o->number = now()->format('ymd').'-'.str_pad((string) $o->id, 4, '0', STR_PAD_LEFT);
                $o->saveQuietly();
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function recalculateTotal(): void
    {
        $this->total = $this->items()->sum('subtotal');
        $this->saveQuietly();
    }
}
