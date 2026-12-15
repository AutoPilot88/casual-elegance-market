<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()
            ->modalDescription('Подкатегории переместятся на уровень выше, товары останутся без категории.')
            ->successRedirectUrl(fn () => static::getResource()::getUrl('index', array_filter(['parent' => $this->record->parent_id])))];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index', array_filter(['parent' => $this->record->parent_id]));
    }

    public function getBreadcrumbs(): array
    {
        $crumbs = [static::getResource()::getUrl('index') => 'Категории'];
        foreach ($this->record->ancestors() as $a) {
            $crumbs[static::getResource()::getUrl('index', ['parent' => $a->id])] = $a->name;
        }
        $crumbs[] = $this->record->name;

        return $crumbs;
    }
}
