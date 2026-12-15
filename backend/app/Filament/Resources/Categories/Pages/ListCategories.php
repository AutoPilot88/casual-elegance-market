<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Folder-like list: shows children of $parent (null = top level). */
class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    #[Url]
    public ?int $parent = null;

    protected ?Category $cachedCategory = null;

    public function mount(): void
    {
        parent::mount();
        if ($this->parent && ! Category::whereKey($this->parent)->exists()) {
            $this->parent = null;
        }
    }

    public function getCurrentCategory(): ?Category
    {
        return $this->parent ? ($this->cachedCategory ??= Category::with('parent.parent')->find($this->parent)) : null;
    }

    public function getTitle(): string
    {
        return $this->getCurrentCategory()?->name ?? 'Категории';
    }

    public function getBreadcrumbs(): array
    {
        $current = $this->getCurrentCategory();
        if (! $current) {
            return [];
        }
        $crumbs = [CategoryResource::getUrl('index') => 'Категории'];
        foreach ($current->ancestors() as $a) {
            $crumbs[CategoryResource::getUrl('index', ['parent' => $a->id])] = $a->name;
        }
        $crumbs[] = $current->name;

        return $crumbs;
    }

    protected function getHeaderActions(): array
    {
        $current = $this->getCurrentCategory();

        return array_values(array_filter([
            $current ? Action::make('up')->label('Назад')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                ->url(CategoryResource::getUrl('index', array_filter(['parent' => $current->parent_id]))) : null,
            $current ? Action::make('editParent')->label('Изменить')->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                ->url(CategoryResource::getUrl('edit', ['record' => $current])) : null,
            CreateAction::make()->label($current ? 'Подкатегория' : 'Создать')
                ->url(CategoryResource::getUrl('create', array_filter(['parent' => $this->parent]))),
        ]));
    }
}
