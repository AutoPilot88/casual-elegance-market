<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $breadcrumbs = [];
        $c = $this->category;
        $guard = 0;
        while ($c && $guard++ < 10) {
            array_unshift($breadcrumbs, ['name' => $c->name, 'slug' => $c->slug]);
            $c = $c->parent;
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => (float) $this->price,
            'description' => $this->description,
            'sizes' => $this->sizes,
            'dimensions' => $this->dimensions,
            'images' => $this->images->map(fn ($i) => $i->url)->values(),
            'section' => $this->section ? SectionResource::make($this->section) : null,
            'breadcrumbs' => $breadcrumbs,
        ];
    }
}
