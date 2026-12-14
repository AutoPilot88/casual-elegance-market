<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Section extends Model
{
    public const IN_STOCK = 'in-stock';
    public const PREORDER = 'preorder';

    protected $fillable = ['name', 'slug', 'color', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(fn (Section $s) => $s->slug = $s->slug ?: Str::slug($s->name));
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
