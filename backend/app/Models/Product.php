<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = ['category_id', 'section_id', 'name', 'slug', 'description', 'sizes', 'dimensions', 'price', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'price' => 'decimal:2'];

    protected static function booted(): void
    {
        static::saving(function (Product $p) {
            $p->slug = $p->slug ?: Str::slug($p->name).'-'.Str::lower(Str::random(5));
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort')->orderBy('id');
    }

    public function cover(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderBy('sort')->orderBy('id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Order inside listings: newest first. */
    public function scopeListing(Builder $q): Builder
    {
        return $q->active()->with(['cover', 'section'])->orderByDesc('created_at')->orderByDesc('id');
    }
}
