<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsEvent extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = ['page_view', 'product_view', 'add_to_cart', 'remove_from_cart', 'checkout_start', 'order_placed'];

    protected $fillable = ['visitor_id', 'session_id', 'type', 'path', 'product_id', 'referrer', 'utm_source', 'utm_medium', 'utm_campaign', 'device', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
