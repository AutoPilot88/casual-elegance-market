<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Page;
use App\Models\Product;
use App\Models\Section;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function config()
    {
        return [
            'name' => config('shop.name'),
            'currency' => config('shop.currency'),
            'sections' => Section::where('is_active', true)->orderBy('sort')->get(['id', 'name', 'slug', 'color']),
        ];
    }

    public function home()
    {
        $sections = Section::where('is_active', true)->orderBy('sort')->get()->map(fn (Section $s) => [
            'id' => $s->id,
            'name' => $s->name,
            'slug' => $s->slug,
            'color' => $s->color,
            'products' => ProductCardResource::collection(
                Product::listing()->where('section_id', $s->id)->limit(8)->get()
            ),
        ])->filter(fn ($s) => $s['products']->count() > 0)->values();

        return ['categories' => Category::tree(), 'sections' => $sections];
    }

    public function categories()
    {
        return ['data' => Category::tree()];
    }

    /** Top-level categories, each with up to 20 newest products (incl. subcategories). */
    public function catalog()
    {
        $data = Category::active()->whereNull('parent_id')->orderBy('sort')->orderBy('name')->get()
            ->map(function (Category $c) {
                $products = Product::listing()->whereIn('category_id', $c->descendantIds())->limit(20)->get();

                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'image' => $c->image_url,
                    'products' => ProductCardResource::collection($products),
                ];
            })->filter(fn ($c) => $c['products']->count() > 0)->values();

        return ['data' => $data];
    }

    public function category(Request $request, string $slug)
    {
        $category = Category::active()->where('slug', $slug)->with(['children' => fn ($q) => $q->active(), 'parent'])->firstOrFail();

        $query = Product::listing()->whereIn('category_id', $category->descendantIds());
        if ($section = $request->query('section')) {
            $query->whereHas('section', fn ($q) => $q->where('slug', $section));
        }
        $products = $query->paginate(24);

        return [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'parent' => $category->parent?->only(['name', 'slug']),
                'children' => $category->children->map->only(['id', 'name', 'slug'])->values(),
            ],
            'products' => ProductCardResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
            ],
        ];
    }

    /** Products by ids — used by the cart to refresh prices/availability. */
    public function products(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->take(100);

        return ProductCardResource::collection(Product::listing()->whereIn('id', $ids)->get());
    }

    public function product(string $slug)
    {
        $product = Product::active()->where('slug', $slug)
            ->with(['images', 'section', 'category.parent.parent'])->firstOrFail();

        $related = Product::listing()->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)->limit(8)->get();

        return [
            'data' => ProductResource::make($product),
            'related' => ProductCardResource::collection($related),
        ];
    }

    public function contacts()
    {
        return ['data' => Contact::where('is_active', true)->orderBy('sort')->get()->map(fn (Contact $c) => [
            'id' => $c->id,
            'type' => $c->type->value,
            'label' => $c->label ?: $c->type->getLabel(),
            'value' => $c->value,
            'url' => $c->link,
        ])];
    }

    public function page(string $slug)
    {
        $page = Page::where('slug', $slug)->firstOrFail();

        return ['data' => [
            'slug' => $page->slug,
            'title' => $page->title,
            'body' => $page->body,
            'updated_at' => $page->updated_at?->toDateString(),
        ]];
    }
}
