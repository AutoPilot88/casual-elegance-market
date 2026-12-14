<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = ['parent_id', 'name', 'slug', 'image', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (Category $c) {
            $c->slug = $c->slug ?: Str::slug($c->name).'-'.Str::lower(Str::random(4));
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort')->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /** IDs of this category and all of its active descendants. */
    public function descendantIds(): array
    {
        $all = static::active()->get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = [$this->id];
        $stack = [$this->id];
        while ($stack) {
            $id = array_pop($stack);
            foreach ($all->get($id, collect()) as $child) {
                $ids[] = $child->id;
                $stack[] = $child->id;
            }
        }

        return $ids;
    }

    /** Full name path, e.g. "Одежда / Платья" — used in admin selects. */
    public function getPathNameAttribute(): string
    {
        $names = [$this->name];
        $p = $this->parent;
        $guard = 0;
        while ($p && $guard++ < 10) {
            array_unshift($names, $p->name);
            $p = $p->parent;
        }

        return implode(' / ', $names);
    }

    public static function selectOptions(?int $exceptId = null): array
    {
        return static::with('parent.parent')->orderBy('name')->get()
            ->reject(fn ($c) => $c->id === $exceptId)
            ->mapWithKeys(fn ($c) => [$c->id => $c->path_name])
            ->sort()->all();
    }

    /** Build nested tree of active categories. */
    public static function tree(): Collection
    {
        $all = static::active()->orderBy('sort')->orderBy('name')->get();
        $byParent = $all->groupBy(fn ($c) => $c->parent_id ?? 0);
        $build = function ($parentId) use (&$build, $byParent) {
            return $byParent->get($parentId, collect())->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'image' => $c->image_url,
                'children' => $build($c->id)->values(),
            ])->values();
        };

        return $build(0);
    }
}
