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
        // subcategories of a deleted category move one level up
        static::deleting(function (Category $c) {
            static::where('parent_id', $c->id)->update(['parent_id' => $c->parent_id]);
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
        return static::subtreeIds($this->id, activeOnly: true);
    }

    /** IDs of a category and all of its descendants. */
    public static function subtreeIds(int $id, bool $activeOnly = false): array
    {
        $all = ($activeOnly ? static::active() : static::query())->get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = [$id];
        $stack = [$id];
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

    /** Product counts per category including all subcategories: [category_id => count]. */
    public static function subtreeProductCounts(): array
    {
        $direct = Product::query()->whereNotNull('category_id')
            ->selectRaw('category_id, count(*) as c')->groupBy('category_id')->pluck('c', 'category_id');
        $parents = static::query()->pluck('parent_id', 'id');
        $totals = [];
        foreach ($direct as $categoryId => $count) {
            $id = $categoryId;
            $guard = 0;
            while ($id && $guard++ < 20) {          // add to the category and each ancestor
                $totals[$id] = ($totals[$id] ?? 0) + $count;
                $id = $parents[$id] ?? null;
            }
        }

        return $totals;
    }

    /** Ancestors from the root down to the direct parent. */
    public function ancestors(): Collection
    {
        $list = collect();
        $p = $this->parent;
        while ($p && $list->count() < 10) {
            $list->prepend($p);
            $p = $p->parent;
        }

        return $list;
    }

    /** Options for "parent" selects; excludes the category itself and its subtree (no cycles). */
    public static function selectOptions(?int $exceptId = null): array
    {
        $except = $exceptId ? static::subtreeIds($exceptId) : [];

        return static::with('parent.parent')->orderBy('name')->get()
            ->reject(fn ($c) => in_array($c->id, $except, true))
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
